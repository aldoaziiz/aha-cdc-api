-- Assessment reports are separate child-level records, independent of registrations.
-- Rich-text content is sanitized by the API before it is stored.

CREATE TABLE assessment_reports (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    child_id BIGINT UNSIGNED NOT NULL,
    assessor_id BIGINT UNSIGNED NOT NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    assessment_date DATE NOT NULL,
    assessment_type VARCHAR(255) NOT NULL,
    child_snapshot JSON NOT NULL,
    assessor_name_snapshot VARCHAR(255) NOT NULL,
    objective LONGTEXT NULL,
    findings LONGTEXT NULL,
    strengths LONGTEXT NULL,
    support_areas LONGTEXT NULL,
    conclusion LONGTEXT NULL,
    recommendations LONGTEXT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'draft',
    published_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY assessment_reports_child_id_index (child_id),
    KEY assessment_reports_assessor_id_index (assessor_id),
    KEY assessment_reports_created_by_index (created_by),
    KEY assessment_reports_assessment_date_index (assessment_date),
    KEY assessment_reports_status_index (status),
    CONSTRAINT assessment_reports_child_id_foreign
        FOREIGN KEY (child_id) REFERENCES children (id) ON DELETE RESTRICT,
    CONSTRAINT assessment_reports_assessor_id_foreign
        FOREIGN KEY (assessor_id) REFERENCES staff (id) ON DELETE RESTRICT,
    CONSTRAINT assessment_reports_created_by_foreign
        FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
