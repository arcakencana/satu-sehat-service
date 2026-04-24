<?php

namespace Arca\Satusehat\Core;

class FhirPayloadMapper
{
    protected static function isFilled($value): bool
    {
        return !($value === null || $value === '' || $value === []);
    }

    protected static function filter(array $payload): array
    {
        return array_filter($payload, fn ($value) => self::isFilled($value));
    }

    protected static function identifierSystem(string $resource): string
    {
        return 'http://sys-ids.kemkes.go.id/'.$resource.'/'.config('satusehat.organization_id');
    }

    protected static function coding(string $system, string $code, ?string $display = null, array $extra = []): array
    {
        return self::filter(array_merge([
            'system' => $system,
            'code' => $code,
            'display' => $display,
        ], $extra));
    }

    protected static function concept(string $system, string $code, ?string $display = null, array $extra = []): array
    {
        return [
            'coding' => [
                self::coding($system, $code, $display, $extra),
            ],
        ];
    }

    protected static function identifier(string $system, string $value, string $use = 'official'): array
    {
        return self::filter([
            'system' => $system,
            'use' => $use,
            'value' => $value,
        ]);
    }

    protected static function reference(string $resource, $value, ?string $display = null): ?array
    {
        if (!self::isFilled($value)) {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        $reference = str_contains((string) $value, '/')
        ? (string) $value
        : $resource.'/'.$value;

        return self::filter([
            'reference' => $reference,
            'display' => $display,
        ]);
    }

    protected static function references(string $resource, $values): array
    {
        if (!self::isFilled($values)) {
            return [];
        }

        if (!is_array($values)) {
            $values = [$values];
        }

        $result = [];

        foreach ($values as $value) {
            $reference = self::reference($resource, $value);

            if ($reference !== null) {
                $result[] = $reference;
            }
        }

        return $result;
    }

    protected static function notes($notes): array
    {
        if (!self::isFilled($notes)) {
            return [];
        }

        if (!is_array($notes)) {
            $notes = [$notes];
        }

        return array_values(array_map(
            fn ($note) => is_array($note) ? $note : ['text' => $note],
            array_filter($notes, fn ($note) => self::isFilled($note))
        ));
    }

    protected static function period(array $data, string $startKey = 'datetime', string $endKey = 'end_datetime'): ?array
    {
        $start = $data[$startKey] ?? null;
        $end = $data[$endKey] ?? null;

        if (!self::isFilled($start) && !self::isFilled($end)) {
            return null;
        }

        return self::filter([
            'start' => $start,
            'end' => $end,
        ]);
    }

    protected static function append(array &$payload, string $key, $value): void
    {
        if (self::isFilled($value)) {
            $payload[$key] = $value;
        }
    }

    public static function encounter($data)
    {
        FhirValidator::required($data, ['patient']);

        $payload = [
            'resourceType' => 'Encounter',
            'status' => $data['status'] ?? 'arrived',
            'class' => $data['class'] ?? self::coding(
                'http://terminology.hl7.org/CodeSystem/v3-ActCode',
                $data['class_code'] ?? 'AMB',
                $data['class_display'] ?? 'ambulatory'
            ),
            'subject' => self::reference('Patient', $data['patient'], $data['patient_display'] ?? null),
        ];

        $identifier = $data['identifier'] ?? $data['no_rawat'] ?? null;

        if (self::isFilled($identifier)) {
            $payload['identifier'] = [
                self::identifier(
                    $data['identifier_system'] ?? self::identifierSystem('encounter'),
                    $identifier,
                    $data['identifier_use'] ?? 'official'
                ),
            ];
        }

        self::append($payload, 'period', $data['period'] ?? self::period($data));

        if (self::isFilled($data['doctor'] ?? null)) {
            $payload['participant'] = [[
                'type' => [[
                    'coding' => [
                        self::coding(
                            'http://terminology.hl7.org/CodeSystem/v3-ParticipationType',
                            $data['participant_code'] ?? 'ATND',
                            $data['participant_display'] ?? 'attender'
                        ),
                    ],
                ]],
                'individual' => self::reference('Practitioner', $data['doctor'], $data['doctor_display'] ?? null),
            ]];
        }

        if (self::isFilled($data['location'] ?? null)) {
            $payload['location'] = [[
                'location' => self::reference('Location', $data['location'], $data['location_display'] ?? null),
            ]];
        }

        self::append(
            $payload,
            'serviceProvider',
            self::reference('Organization', $data['service_provider'] ?? config('satusehat.organization_id'))
        );

        self::append($payload, 'statusHistory', $data['status_history'] ?? null);
        self::append($payload, 'reasonCode', $data['reason_code'] ?? null);
        self::append($payload, 'diagnosis', $data['diagnosis'] ?? null);
        self::append($payload, 'episodeOfCare', self::references('EpisodeOfCare', $data['episode_of_care'] ?? null));

        return $payload;
    }

    public static function condition($data)
    {
        FhirValidator::required($data, ['patient', 'code']);

        $payload = [
            'resourceType' => 'Condition',
            'clinicalStatus' => $data['clinical_status'] ?? self::concept(
                'http://terminology.hl7.org/CodeSystem/condition-clinical',
                'active',
                'Active'
            ),
            'category' => $data['category'] ?? [[
                'coding' => [
                    self::coding(
                        'http://terminology.hl7.org/CodeSystem/condition-category',
                        $data['category_code'] ?? 'encounter-diagnosis',
                        $data['category_display'] ?? 'Encounter Diagnosis'
                    ),
                ],
            ]],
            'code' => $data['codeable_concept'] ?? self::concept(
                $data['system'] ?? 'http://hl7.org/fhir/sid/icd-10',
                $data['code'],
                $data['display'] ?? null
            ),
            'subject' => self::reference('Patient', $data['patient'], $data['patient_display'] ?? null),
        ];

        self::append($payload, 'encounter', self::reference('Encounter', $data['encounter'] ?? null));
        self::append($payload, 'recordedDate', $data['datetime'] ?? $data['recorded_date'] ?? null);
        self::append($payload, 'recorder', self::reference('Practitioner', $data['doctor'] ?? null, $data['doctor_display'] ?? null));
        self::append($payload, 'note', self::notes($data['note'] ?? null));

        return $payload;
    }

    public static function observation($data)
    {
        FhirValidator::required($data, ['patient', 'code']);

        $payload = [
            'resourceType' => 'Observation',
            'status' => $data['status'] ?? 'final',
            'code' => $data['codeable_concept'] ?? self::concept(
                $data['system'] ?? 'http://loinc.org',
                $data['code'],
                $data['display'] ?? null
            ),
            'subject' => self::reference('Patient', $data['patient'], $data['patient_display'] ?? null),
        ];

        self::append($payload, 'category', $data['category'] ?? null);
        self::append($payload, 'encounter', self::reference('Encounter', $data['encounter'] ?? null));
        self::append($payload, 'effectiveDateTime', $data['datetime'] ?? null);

        if (array_key_exists('value', $data) && self::isFilled($data['value'])) {
            $payload['valueQuantity'] = self::filter([
                'value' => $data['value'],
                'unit' => $data['unit'] ?? null,
                'system' => $data['unit_system'] ?? 'http://unitsofmeasure.org',
                'code' => $data['unit_code'] ?? $data['unit'] ?? null,
            ]);
        }

        self::append($payload, 'valueCodeableConcept', $data['value_codeable_concept'] ?? null);
        self::append($payload, 'valueString', $data['value_string'] ?? null);
        self::append($payload, 'component', $data['component'] ?? $data['components'] ?? null);
        self::append($payload, 'performer', self::references('Practitioner', $data['performer'] ?? $data['doctor'] ?? null));

        return $payload;
    }

    public static function procedure($data)
    {
        FhirValidator::required($data, ['patient', 'code']);

        $payload = [
            'resourceType' => 'Procedure',
            'status' => $data['status'] ?? 'completed',
            'code' => $data['codeable_concept'] ?? self::concept(
                $data['system'] ?? 'http://hl7.org/fhir/sid/icd-9-cm',
                $data['code'],
                $data['display'] ?? null
            ),
            'subject' => self::reference('Patient', $data['patient'], $data['patient_display'] ?? null),
        ];

        self::append($payload, 'encounter', self::reference('Encounter', $data['encounter'] ?? null));
        self::append($payload, 'performedDateTime', $data['datetime'] ?? null);
        self::append($payload, 'performer', self::references('Practitioner', $data['performer'] ?? $data['doctor'] ?? null));

        return $payload;
    }

    public static function composition($data)
    {
        FhirValidator::required($data, ['patient']);

        $payload = [
            'resourceType' => 'Composition',
            'status' => $data['status'] ?? 'preliminary',
            'type' => $data['type'] ?? self::concept(
                $data['system'] ?? 'http://loinc.org',
                $data['code'] ?? '18842-5',
                $data['display'] ?? 'Discharge summary'
            ),
            'subject' => self::reference('Patient', $data['patient'], $data['patient_display'] ?? null),
            'date' => $data['datetime'] ?? now()->toIso8601String(),
            'title' => $data['title'] ?? 'Clinical Document',
        ];

        $identifier = $data['identifier'] ?? null;

        if (self::isFilled($identifier)) {
            $payload['identifier'] = [
                self::identifier(
                    $data['identifier_system'] ?? self::identifierSystem('composition'),
                    $identifier,
                    $data['identifier_use'] ?? 'official'
                ),
            ];
        }

        $author = self::reference('Practitioner', $data['doctor'] ?? null, $data['doctor_display'] ?? null)
        ?? self::reference('Organization', config('satusehat.organization_id'));

        $payload['author'] = [$author];

        self::append($payload, 'encounter', self::reference('Encounter', $data['encounter'] ?? null));
        self::append($payload, 'custodian', self::reference('Organization', $data['custodian'] ?? config('satusehat.organization_id')));
        self::append($payload, 'section', $data['section'] ?? null);

        return $payload;
    }

    public static function medication($data)
    {
        FhirValidator::required($data, ['code']);

        return self::filter([
            'resourceType' => 'Medication',
            'identifier' => [
                self::identifier(
                    $data['identifier_system'] ?? self::identifierSystem('medication'),
                    $data['identifier'] ?? $data['code'],
                    $data['identifier_use'] ?? 'official'
                ),
            ],
            'status' => $data['status'] ?? 'active',
            'code' => $data['codeable_concept'] ?? self::concept(
                $data['system'] ?? 'http://sys-ids.kemkes.go.id/kfa',
                $data['code'],
                $data['display'] ?? null
            ),
            'extension' => [
                [
                    'url' => 'https://fhir.kemkes.go.id/r4/StructureDefinition/MedicationType',
                    'valueCodeableConcept' => [
                        'coding' => [
                            [
                                'system' => 'http://terminology.kemkes.go.id/CodeSystem/medication-type',
                                'code' => $data['medication_type'] ?? 'NC',
                                'display' => 'Non Compound'
                            ]
                        ]
                    ]
                ]
            ],
            'form' => $data['form'] ?? (
                self::isFilled($data['form_code'] ?? null)
                ? self::concept(
                    $data['form_system'] ?? 'http://terminology.kemkes.go.id/CodeSystem/medication-form',
                    $data['form_code'],
                    $data['form_display'] ?? null
                )
                : null
            ),
        ]);
    }

    public static function medicationRequest($data)
    {
        FhirValidator::required($data, ['patient', 'medication']);

        $payload = [
            'resourceType' => 'MedicationRequest',
            'status' => $data['status'] ?? 'active',
            'intent' => $data['intent'] ?? 'order',
            'medicationReference' => self::reference('Medication', $data['medication'], $data['medication_display'] ?? null),
            'subject' => self::reference('Patient', $data['patient'], $data['patient_display'] ?? null),
        ];

        $identifier = $data['identifier'] ?? null;

        if (self::isFilled($identifier)) {
            $payload['identifier'] = [
                self::identifier(
                    $data['identifier_system'] ?? self::identifierSystem('medication-request'),
                    $identifier,
                    $data['identifier_use'] ?? 'official'
                ),
            ];
        }

        self::append($payload, 'encounter', self::reference('Encounter', $data['encounter'] ?? null));
        self::append($payload, 'authoredOn', $data['datetime'] ?? $data['authored_on'] ?? null);
        self::append($payload, 'requester', self::reference('Practitioner', $data['doctor'] ?? null, $data['doctor_display'] ?? null));
        self::append($payload, 'dosageInstruction', $data['dosage_instruction'] ?? null);
        self::append($payload, 'note', self::notes($data['note'] ?? null));

        return $payload;
    }

    public static function medicationDispense($data)
    {
        FhirValidator::required($data, ['patient', 'medication']);

        $payload = [
            'resourceType' => 'MedicationDispense',
            'status' => $data['status'] ?? 'completed',
            'medicationReference' => self::reference('Medication', $data['medication'], $data['medication_display'] ?? null),
            'subject' => self::reference('Patient', $data['patient'], $data['patient_display'] ?? null),
        ];

        self::append($payload, 'context', self::reference('Encounter', $data['encounter'] ?? $data['context'] ?? null));
        self::append($payload, 'authorizingPrescription', self::references('MedicationRequest', $data['request'] ?? null));
        self::append($payload, 'whenHandedOver', $data['datetime'] ?? $data['when_handed_over'] ?? null);
        self::append($payload, 'performer', $data['performer'] ?? null);
        self::append($payload, 'dosageInstruction', $data['dosage_instruction'] ?? null);

        return $payload;
    }

    public static function allergyIntolerance($data)
    {
        FhirValidator::required($data, ['patient', 'code']);

        $payload = [
            'resourceType' => 'AllergyIntolerance',
            'clinicalStatus' => $data['clinical_status'] ?? self::concept(
                'http://terminology.hl7.org/CodeSystem/allergyintolerance-clinical',
                'active',
                'Active'
            ),
            'verificationStatus' => $data['verification_status'] ?? self::concept(
                'http://terminology.hl7.org/CodeSystem/allergyintolerance-verification',
                'confirmed',
                'Confirmed'
            ),
            'criticality' => $data['criticality'] ?? 'low',
            'code' => $data['codeable_concept'] ?? self::concept(
                $data['system'] ?? 'http://snomed.info/sct',
                $data['code'],
                $data['display'] ?? null
            ),
            'patient' => self::reference('Patient', $data['patient'], $data['patient_display'] ?? null),
        ];

        $identifier = $data['identifier'] ?? null;

        if (self::isFilled($identifier)) {
            $payload['identifier'] = [
                self::identifier(
                    $data['identifier_system'] ?? self::identifierSystem('allergy'),
                    $identifier,
                    $data['identifier_use'] ?? 'official'
                ),
            ];
        }

        self::append($payload, 'encounter', self::reference('Encounter', $data['encounter'] ?? null));
        self::append($payload, 'recordedDate', $data['recorded_date'] ?? $data['datetime'] ?? null);
        self::append($payload, 'recorder', self::reference('Practitioner', $data['doctor'] ?? null, $data['doctor_display'] ?? null));
        self::append($payload, 'note', self::notes($data['note'] ?? null));

        if (self::isFilled($data['reaction'] ?? null)) {
            $payload['reaction'] = $data['reaction'];
        } elseif (self::isFilled($data['manifestation_code'] ?? null)) {
            $payload['reaction'] = [[
                'manifestation' => [[
                    'coding' => [
                        self::coding(
                            $data['manifestation_system'] ?? 'http://snomed.info/sct',
                            $data['manifestation_code'],
                            $data['manifestation_display'] ?? null
                        ),
                    ],
                ]],
            ]];
        }

        return $payload;
    }

    public static function imagingStudy($data)
    {
        FhirValidator::required($data, ['patient']);

        $payload = [
            'resourceType' => 'ImagingStudy',
            'status' => $data['status'] ?? 'available',
            'subject' => self::reference('Patient', $data['patient'], $data['patient_display'] ?? null),
        ];

        $identifier = $data['identifier'] ?? null;

        if (self::isFilled($identifier)) {
            $payload['identifier'] = [
                self::identifier(
                    $data['identifier_system'] ?? self::identifierSystem('imaging-study'),
                    $identifier,
                    $data['identifier_use'] ?? 'official'
                ),
            ];
        }

        self::append($payload, 'encounter', self::reference('Encounter', $data['encounter'] ?? null));
        self::append($payload, 'started', $data['datetime'] ?? null);
        self::append($payload, 'basedOn', self::references('ServiceRequest', $data['service_request'] ?? null));
        self::append($payload, 'description', $data['description'] ?? null);
        self::append($payload, 'series', $data['series'] ?? null);

        return $payload;
    }

    public static function serviceRequest($data)
    {
        FhirValidator::required($data, ['patient', 'code']);

        $payload = [
            'resourceType' => 'ServiceRequest',
            'status' => $data['status'] ?? 'active',
            'intent' => $data['intent'] ?? 'order',
            'code' => $data['codeable_concept'] ?? self::concept(
                $data['system'] ?? 'http://loinc.org',
                $data['code'],
                $data['display'] ?? null
            ),
            'subject' => self::reference('Patient', $data['patient'], $data['patient_display'] ?? null),
        ];

        self::append($payload, 'encounter', self::reference('Encounter', $data['encounter'] ?? null));
        self::append($payload, 'authoredOn', $data['datetime'] ?? $data['authored_on'] ?? null);
        self::append($payload, 'requester', self::reference('Practitioner', $data['doctor'] ?? null, $data['doctor_display'] ?? null));
        self::append($payload, 'specimen', self::references('Specimen', $data['specimen'] ?? null));
        self::append($payload, 'note', self::notes($data['note'] ?? null));

        return $payload;
    }

    public static function clinicalImpression($data)
    {
        FhirValidator::required($data, ['patient']);

        $payload = [
            'resourceType' => 'ClinicalImpression',
            'status' => $data['status'] ?? 'completed',
            'subject' => self::reference('Patient', $data['patient'], $data['patient_display'] ?? null),
        ];

        self::append($payload, 'description', $data['description'] ?? null);
        self::append($payload, 'summary', $data['summary'] ?? null);
        self::append($payload, 'encounter', self::reference('Encounter', $data['encounter'] ?? null));
        self::append($payload, 'effectiveDateTime', $data['datetime'] ?? null);
        self::append($payload, 'assessor', self::reference('Practitioner', $data['doctor'] ?? null, $data['doctor_display'] ?? null));

        return $payload;
    }

    public static function immunization($data)
    {
        FhirValidator::required($data, ['patient', 'code']);

        $payload = [
            'resourceType' => 'Immunization',
            'status' => $data['status'] ?? 'completed',
            'vaccineCode' => $data['vaccine_code'] ?? self::concept(
                $data['system'] ?? 'http://hl7.org/fhir/sid/cvx',
                $data['code'],
                $data['display'] ?? null
            ),
            'patient' => self::reference('Patient', $data['patient'], $data['patient_display'] ?? null),
        ];

        self::append($payload, 'encounter', self::reference('Encounter', $data['encounter'] ?? null));
        self::append($payload, 'occurrenceDateTime', $data['datetime'] ?? null);

        if (self::isFilled($data['doctor'] ?? null)) {
            $payload['performer'] = [[
                'actor' => self::reference('Practitioner', $data['doctor'], $data['doctor_display'] ?? null),
            ]];
        }

        return $payload;
    }

    public static function questionnaireResponse($data)
    {
        FhirValidator::required($data, ['questionnaire']);

        $payload = [
            'resourceType' => 'QuestionnaireResponse',
            'questionnaire' => $data['questionnaire'],
            'status' => $data['status'] ?? 'completed',
            'item' => $data['item'] ?? $data['items'] ?? [],
        ];

        $identifier = $data['identifier'] ?? null;

        if (self::isFilled($identifier)) {
            $payload['identifier'] = [
                self::identifier(
                    $data['identifier_system'] ?? self::identifierSystem('questionnaire-response'),
                    $identifier,
                    $data['identifier_use'] ?? 'official'
                ),
            ];
        }

        self::append($payload, 'subject', self::reference('Patient', $data['patient'] ?? null, $data['patient_display'] ?? null));
        self::append($payload, 'encounter', self::reference('Encounter', $data['encounter'] ?? null));
        self::append($payload, 'authored', $data['datetime'] ?? $data['authored'] ?? null);
        self::append($payload, 'author', self::reference('Practitioner', $data['doctor'] ?? null, $data['doctor_display'] ?? null));
        self::append($payload, 'source', self::reference('Patient', $data['source'] ?? $data['patient'] ?? null));

        return $payload;
    }

    public static function medicationStatement($data)
    {
        FhirValidator::required($data, ['patient', 'medication']);

        $payload = [
            'resourceType' => 'MedicationStatement',
            'status' => $data['status'] ?? 'active',
            'medicationReference' => self::reference('Medication', $data['medication'], $data['medication_display'] ?? null),
            'subject' => self::reference('Patient', $data['patient'], $data['patient_display'] ?? null),
        ];

        self::append($payload, 'context', self::reference('Encounter', $data['encounter'] ?? $data['context'] ?? null));
        self::append($payload, 'effectiveDateTime', $data['datetime'] ?? null);
        self::append($payload, 'derivedFrom', self::references('MedicationDispense', $data['dispense'] ?? null));
        self::append($payload, 'note', self::notes($data['note'] ?? null));
        self::append($payload, 'dosage', $data['dosage'] ?? null);

        return $payload;
    }

    public static function careplan($data)
    {
        FhirValidator::required($data, ['patient']);

        $payload = [
            'resourceType' => 'CarePlan',
            'status' => $data['status'] ?? 'active',
            'intent' => $data['intent'] ?? 'plan',
            'title' => $data['title'] ?? 'Care Plan',
            'subject' => self::reference('Patient', $data['patient'], $data['patient_display'] ?? null),
        ];

        self::append($payload, 'encounter', self::reference('Encounter', $data['encounter'] ?? null));
        self::append($payload, 'description', $data['description'] ?? null);
        self::append($payload, 'note', self::notes($data['note'] ?? null));

        return $payload;
    }

    public static function specimen($data)
    {
        FhirValidator::required($data, ['patient']);

        $payload = [
            'resourceType' => 'Specimen',
            'status' => $data['status'] ?? 'available',
            'subject' => self::reference('Patient', $data['patient'], $data['patient_display'] ?? null),
        ];

        if (self::isFilled($data['code'] ?? null)) {
            $payload['type'] = self::concept(
                $data['system'] ?? 'http://snomed.info/sct',
                $data['code'],
                $data['display'] ?? null
            );
        } elseif (self::isFilled($data['type'] ?? null)) {
            $payload['type'] = ['text' => $data['type']];
        }

        self::append($payload, 'receivedTime', $data['datetime'] ?? null);
        self::append($payload, 'request', self::references('ServiceRequest', $data['service_request_id'] ?? $data['service_request'] ?? null));

        return $payload;
    }

    public static function diagnosticReport($data)
    {
        FhirValidator::required($data, ['patient']);

        $payload = [
            'resourceType' => 'DiagnosticReport',
            'status' => $data['status'] ?? 'final',
            'subject' => self::reference('Patient', $data['patient'], $data['patient_display'] ?? null),
        ];

        if (self::isFilled($data['code'] ?? null)) {
            $payload['code'] = self::concept(
                $data['system'] ?? 'http://loinc.org',
                $data['code'],
                $data['display'] ?? null
            );
        }

        self::append($payload, 'encounter', self::reference('Encounter', $data['encounter'] ?? null));
        self::append($payload, 'effectiveDateTime', $data['datetime'] ?? null);
        self::append($payload, 'result', self::references('Observation', $data['result'] ?? $data['observations'] ?? null));
        self::append($payload, 'conclusion', $data['conclusion'] ?? null);

        return $payload;
    }

    public static function episodeOfCare($data)
    {
        FhirValidator::required($data, ['patient']);

        $payload = [
            'resourceType' => 'EpisodeOfCare',
            'status' => $data['status'] ?? 'active',
            'patient' => self::reference('Patient', $data['patient'], $data['patient_display'] ?? null),
        ];

        $identifier = $data['identifier'] ?? null;

        if (self::isFilled($identifier)) {
            $payload['identifier'] = [
                self::identifier(
                    $data['identifier_system'] ?? self::identifierSystem('episodeofcare'),
                    $identifier,
                    $data['identifier_use'] ?? 'official'
                ),
            ];
        }

        self::append($payload, 'type', $data['type'] ?? null);
        self::append($payload, 'period', $data['period'] ?? self::period($data));
        self::append($payload, 'referralRequest', self::references('ServiceRequest', $data['service_request'] ?? null));
        self::append($payload, 'careManager', self::reference('Practitioner', $data['doctor'] ?? null, $data['doctor_display'] ?? null));
        self::append(
            $payload,
            'managingOrganization',
            self::reference('Organization', $data['organization'] ?? config('satusehat.organization_id'))
        );

        return $payload;
    }
}
