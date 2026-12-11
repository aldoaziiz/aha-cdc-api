<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\AssessmentReport;
use App\Models\Child;
use App\Models\Staff;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AssessmentReportController extends Controller
{
    private const CONTENT_FIELDS = [
        'objective',
        'findings',
        'strengths',
        'support_areas',
        'conclusion',
        'recommendations',
    ];

    private function authorizeReportAccess(): User
    {
        $user = auth()->user();

        abort_unless(in_array($user?->role, ['admin', 'therapist'], true), 403, 'Forbidden');

        return $user;
    }

    public function children(Request $request)
    {
        $this->authorizeReportAccess();

        $query = Child::query()
            ->with(['school:id,name', 'schoolClass:id,name'])
            ->select(['id', 'name', 'id_number', 'birth_date', 'gender', 'school_id', 'school_class_id'])
            ->orderBy('name');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($childQuery) use ($search) {
                $childQuery
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('id_number', 'like', '%'.$search.'%');
            });
        }

        return response()->json($query->paginate(min(max($request->integer('per_page', 20), 1), 50)));
    }

    public function assessors()
    {
        $this->authorizeReportAccess();

        $assessors = Staff::query()
            ->with(['staffRole:id,name', 'status:id,name'])
            ->whereHas('staffRole', fn ($query) => $query->whereRaw('LOWER(name) = ?', ['therapist']))
            ->orderBy('name')
            ->get(['id', 'name', 'staff_role_id', 'status_id']);

        return response()->json(['data' => $assessors]);
    }

    public function index(Request $request)
    {
        $this->authorizeReportAccess();

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['draft', 'published'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = AssessmentReport::query()
            ->with(['creator:id,name'])
            ->latest('assessment_date')
            ->latest('id');

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (! empty($validated['search'])) {
            $term = '%'.$validated['search'].'%';
            $query->where(function ($builder) use ($term) {
                $builder->where('assessment_type', 'like', $term)
                    ->orWhere('assessor_name_snapshot', 'like', $term)
                    ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(child_snapshot, '$.name')) LIKE ?", [$term]);
            });
        }

        return response()->json($query->paginate($validated['per_page'] ?? 10));
    }

    public function store(Request $request)
    {
        $user = $this->authorizeReportAccess();
        $validated = $this->validateReport($request, true);

        $child = Child::query()->findOrFail($validated['child_id']);
        $assessor = $this->findTherapist($validated['assessor_id']);

        $report = AssessmentReport::create([
            ...$this->cleanContent($validated),
            'child_id' => $child->id,
            'assessor_id' => $assessor->id,
            'created_by' => $user->id,
            'assessment_date' => $validated['assessment_date'],
            'assessment_type' => trim($validated['assessment_type']),
            'child_snapshot' => $this->childSnapshot($child),
            'assessor_name_snapshot' => $assessor->name,
            'status' => 'draft',
        ]);

        return response()->json([
            'message' => 'Assessment report draft created.',
            'data' => $report->load('creator:id,name'),
        ], 201);
    }

    public function show(int $id)
    {
        $this->authorizeReportAccess();

        return response()->json([
            'data' => AssessmentReport::with('creator:id,name')->findOrFail($id),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $user = $this->authorizeReportAccess();
        $report = AssessmentReport::findOrFail($id);
        $this->authorizeDraftOwner($report, $user);

        $validated = $this->validateReport($request, false);
        $updates = $this->cleanContent($validated);

        foreach (['assessment_date', 'assessment_type'] as $field) {
            if (array_key_exists($field, $validated)) {
                $updates[$field] = $field === 'assessment_type'
                    ? trim($validated[$field])
                    : $validated[$field];
            }
        }

        if (array_key_exists('child_id', $validated)) {
            $child = Child::query()->findOrFail($validated['child_id']);
            $updates['child_id'] = $child->id;
            $updates['child_snapshot'] = $this->childSnapshot($child);
        }

        if (array_key_exists('assessor_id', $validated)) {
            $assessor = $this->findTherapist($validated['assessor_id']);
            $updates['assessor_id'] = $assessor->id;
            $updates['assessor_name_snapshot'] = $assessor->name;
        }

        $report->update($updates);

        return response()->json([
            'message' => 'Assessment report draft saved.',
            'data' => $report->fresh('creator:id,name'),
        ]);
    }

    public function publish(int $id)
    {
        $user = $this->authorizeReportAccess();
        $report = AssessmentReport::findOrFail($id);
        $this->authorizeDraftOwner($report, $user);

        $missing = [];
        foreach (self::CONTENT_FIELDS as $field) {
            if (trim(strip_tags((string) $report->{$field})) === '') {
                $missing[] = $field;
            }
        }

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'content' => 'Lengkapi semua bagian laporan sebelum publish: '.implode(', ', $missing).'.',
            ]);
        }

        $report->update([
            'status' => 'published',
            'published_at' => now(),
        ]);

        return response()->json([
            'message' => 'Assessment report published and locked.',
            'data' => $report->fresh('creator:id,name'),
        ]);
    }

    public function destroy(int $id)
    {
        $user = $this->authorizeReportAccess();
        $report = AssessmentReport::findOrFail($id);

        abort_unless((int) $report->created_by === (int) $user->id, 403, 'Only the report creator can delete it.');

        $report->delete();

        return response()->json(['message' => 'Assessment report permanently deleted.']);
    }

    public function pdf(int $id)
    {
        $this->authorizeReportAccess();

        $report = AssessmentReport::findOrFail($id);
        $pdf = Pdf::loadView('pdf.assessment-report', ['report' => $report])
            ->setPaper('a4', 'portrait');

        return $pdf->stream('assessment-report-'.$report->id.'.pdf');
    }

    private function validateReport(Request $request, bool $required): array
    {
        $mode = $required ? 'required' : 'sometimes';

        $validated = $request->validate([
            'child_id' => [$mode, 'integer', 'exists:children,id'],
            'assessor_id' => [$mode, 'integer', 'exists:staff,id'],
            'assessment_date' => [$mode, 'date'],
            'assessment_type' => [$mode, 'string', 'max:255'],
            'objective' => ['sometimes', 'nullable', 'string', 'max:50000'],
            'findings' => ['sometimes', 'nullable', 'string', 'max:100000'],
            'strengths' => ['sometimes', 'nullable', 'string', 'max:50000'],
            'support_areas' => ['sometimes', 'nullable', 'string', 'max:50000'],
            'conclusion' => ['sometimes', 'nullable', 'string', 'max:50000'],
            'recommendations' => ['sometimes', 'nullable', 'string', 'max:50000'],
        ]);

        if (array_key_exists('assessor_id', $validated)) {
            $this->findTherapist($validated['assessor_id']);
        }

        foreach (self::CONTENT_FIELDS as $field) {
            if (array_key_exists($field, $validated)) {
                $validated[$field] = $this->sanitizeRichText($validated[$field] ?? '');
            }
        }

        return $validated;
    }

    private function cleanContent(array $validated): array
    {
        return collect(self::CONTENT_FIELDS)
            ->filter(fn ($field) => array_key_exists($field, $validated))
            ->mapWithKeys(fn ($field) => [$field => $validated[$field]])
            ->all();
    }

    private function findTherapist(int $id): Staff
    {
        $staff = Staff::query()
            ->with('staffRole:id,name')
            ->findOrFail($id);

        if (strtolower((string) $staff->staffRole?->name) !== 'therapist') {
            throw ValidationException::withMessages([
                'assessor_id' => 'Assessor must be a therapist.',
            ]);
        }

        return $staff;
    }

    private function authorizeDraftOwner(AssessmentReport $report, User $user): void
    {
        abort_unless((int) $report->created_by === (int) $user->id, 403, 'Only the report creator can edit it.');
        abort_unless($report->status === 'draft', 422, 'Published reports cannot be edited.');
    }

    private function childSnapshot(Child $child): array
    {
        $child->loadMissing(['school:id,name', 'schoolClass:id,name']);

        $guardians = DB::table('child_guardians as cg')
            ->join('guardians as g', 'g.id', '=', 'cg.guardian_id')
            ->leftJoin('guardian_roles as gr', 'gr.id', '=', 'cg.guardian_role_id')
            ->where('cg.child_id', $child->id)
            ->orderBy('cg.id')
            ->get([
                'g.name',
                'g.phone',
                'gr.name as role',
            ])
            ->map(fn ($guardian) => [
                'name' => $guardian->name,
                'phone' => $guardian->phone,
                'role' => $guardian->role,
            ])
            ->values()
            ->all();

        return [
            'name' => $child->name,
            'birth_date' => $child->birth_date,
            'gender' => $child->gender,
            'school' => $child->school?->name,
            'school_class' => $child->schoolClass?->name,
            'guardians' => $guardians,
        ];
    }

    private function sanitizeRichText(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument('1.0', 'UTF-8');
        $document->loadHTML('<?xml encoding="UTF-8"><div>'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->documentElement;
        if (! $root) {
            return '';
        }

        $allowed = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'h2', 'h3', 'blockquote'];
        $render = function (DOMNode $node) use (&$render, $allowed): string {
            if ($node->nodeType === XML_TEXT_NODE) {
                return htmlspecialchars($node->nodeValue ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            }

            if (! $node instanceof DOMElement) {
                $output = '';
                foreach ($node->childNodes as $child) {
                    $output .= $render($child);
                }
                return $output;
            }

            $tag = strtolower($node->tagName);
            $children = '';
            foreach ($node->childNodes as $child) {
                $children .= $render($child);
            }

            if ($tag === 'div') {
                return '<p>'.$children.'</p>';
            }

            if (! in_array($tag, $allowed, true)) {
                return $children;
            }

            if ($tag === 'br') {
                return '<br>';
            }

            return '<'.$tag.'>'.$children.'</'.$tag.'>';
        };

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $render($child);
        }

        return trim($output);
    }
}
