<?php

$resource = function (string $resourceType, array $dependsOn = [], array $variants = []): array {
    return [
        'resource_type' => $resourceType,
        'enabled' => false,
        'depends_on' => $dependsOn,
        'description' => null,
        'source' => [
            'table' => null,
            'alias' => null,
            'primary_key' => [],
            'joins' => [],
            'filters' => [],
            'group_by' => [],
            'order_by' => [],
        ],
        'context' => [
            'uses_patient_ihs' => false,
            'uses_practitioner_ihs' => false,
            'uses_encounter' => false,
            'uses_location' => false,
            'uses_organization' => false,
        ],
        'tracker' => [
            'table' => null,
            'alias' => null,
            'join_on' => [],
            'resource_id_column' => null,
            'upsert_keys' => [],
        ],
        'payload' => [
            'identifier' => [],
            'references' => [],
            'fields' => [],
            'constants' => [],
            'transforms' => [],
        ],
        'variants' => $variants,
        'notes' => [],
    ];
};

$variant = function (string $name): array {
    return [
        'name' => $name,
        'enabled' => false,
        'description' => null,
        'source' => [
            'table' => null,
            'alias' => null,
            'primary_key' => [],
            'joins' => [],
            'filters' => [],
            'group_by' => [],
            'order_by' => [],
        ],
        'tracker' => [
            'table' => null,
            'alias' => null,
            'join_on' => [],
            'resource_id_column' => null,
            'upsert_keys' => [],
        ],
        'payload' => [
            'identifier' => [],
            'references' => [],
            'fields' => [],
            'constants' => [],
            'transforms' => [],
        ],
        'notes' => [],
    ];
};

return [
    'defaults' => [
        'organization_id' => env('SATUSEHAT_ORGANIZATION_ID'),
        'datetime_format' => 'Y-m-d\TH:i:sP',
        'timezone' => env('APP_TIMEZONE', 'UTC'),
    ],

    'resource_order' => [
        'encounter',
        'condition',
        'observation',
        'procedure',
        'composition',
        'medication',
        'medication_request',
        'medication_dispense',
        'allergy_intolerance',
        'imaging_study',
        'service_request',
        'clinical_impression',
        'immunization',
        'questionnaire_response',
        'medication_statement',
        'care_plan',
        'specimen',
        'diagnostic_report',
        'episode_of_care',
    ],

    'resources' => [
        'encounter' => $resource('Encounter'),
        'condition' => $resource('Condition', ['encounter']),
        'observation' => $resource('Observation', ['encounter'], [
            'vital_sign' => $variant('vital_sign'),
            'laboratory' => $variant('laboratory'),
            'radiology' => $variant('radiology'),
        ]),
        'procedure' => $resource('Procedure', ['encounter']),
        'composition' => $resource('Composition', ['encounter']),
        'medication' => $resource('Medication'),
        'medication_request' => $resource('MedicationRequest', ['encounter', 'medication'], [
            'non_racikan' => $variant('non_racikan'),
            'racikan' => $variant('racikan'),
        ]),
        'medication_dispense' => $resource('MedicationDispense', ['encounter', 'medication', 'medication_request']),
        'allergy_intolerance' => $resource('AllergyIntolerance', ['encounter']),
        'imaging_study' => $resource('ImagingStudy', ['encounter', 'service_request'], [
            'radiology' => $variant('radiology'),
        ]),
        'service_request' => $resource('ServiceRequest', ['encounter'], [
            'laboratory' => $variant('laboratory'),
            'radiology' => $variant('radiology'),
        ]),
        'clinical_impression' => $resource('ClinicalImpression', ['encounter']),
        'immunization' => $resource('Immunization', ['encounter', 'medication']),
        'questionnaire_response' => $resource('QuestionnaireResponse', ['encounter']),
        'medication_statement' => $resource('MedicationStatement', ['encounter', 'medication'], [
            'non_racikan' => $variant('non_racikan'),
            'racikan' => $variant('racikan'),
        ]),
        'care_plan' => $resource('CarePlan', ['encounter']),
        'specimen' => $resource('Specimen', ['encounter', 'service_request'], [
            'laboratory' => $variant('laboratory'),
            'radiology' => $variant('radiology'),
        ]),
        'diagnostic_report' => $resource('DiagnosticReport', ['encounter'], [
            'laboratory' => $variant('laboratory'),
            'radiology' => $variant('radiology'),
        ]),
        'episode_of_care' => $resource('EpisodeOfCare'),
    ],
];
