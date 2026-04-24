<?php

namespace Arca\Satusehat\Bridge;

class BridgeManager
{
    protected function rows($rows): array
    {
        if ($rows === null) {
            return [];
        }

        if ($rows instanceof \Illuminate\Support\Collection) {
            return $rows->all();
        }

        if (is_array($rows)) {
            return array_is_list($rows) ? $rows : [$rows];
        }

        return [$rows];
    }

    protected function dispatch($rows, string $bridge, string $method = 'send'): void
    {
        foreach ($this->rows($rows) as $row) {
            app($bridge)->{$method}($row);
        }
    }

    public function episodeOfCare($rows)
    {
        $this->dispatch($rows, EpisodeOfCareBridge::class);
    }

    public function encounter($rows)
    {
        $this->dispatch($rows, EncounterBridge::class);
    }

    public function condition($rows)
    {
        $this->dispatch($rows, ConditionBridge::class);
    }

    public function observation($rows)
    {
        $this->dispatch($rows, ObservationBridge::class, 'vital');
    }

    public function procedure($rows)
    {
        $this->dispatch($rows, ProcedureBridge::class);
    }

    public function clinicalImpression($rows)
    {
        $this->dispatch($rows, ClinicalImpressionBridge::class);
    }

    public function carePlan($rows)
    {
        $this->dispatch($rows, CarePlanBridge::class);
    }

    public function allergyIntolerance($rows)
    {
        $this->dispatch($rows, AllergyIntoleranceBridge::class);
    }

    public function composition($rows)
    {
        $this->dispatch($rows, CompositionBridge::class);
    }

    public function questionnaireResponse($rows)
    {
        $this->dispatch($rows, QuestionnaireResponseBridge::class);
    }

    public function medication($rows)
    {
        $this->dispatch($rows, MedicationBridge::class);
    }

    public function medicationRequest($rows)
    {
        $this->dispatch($rows, MedicationRequestBridge::class);
    }

    public function medicationDispense($rows)
    {
        $this->dispatch($rows, MedicationDispenseBridge::class);
    }

    public function medicationStatement($rows)
    {
        $this->dispatch($rows, MedicationStatementBridge::class);
    }

    public function immunization($rows)
    {
        $this->dispatch($rows, ImmunizationBridge::class);
    }

    public function labServiceRequest($rows)
    {
        $this->dispatch($rows, LabServiceRequestBridge::class);
    }

    public function labSpecimen($rows)
    {
        $this->dispatch($rows, LabSpecimenBridge::class);
    }

    public function labObservation($rows)
    {
        $this->dispatch($rows, LabObservationBridge::class);
    }

    public function labDiagnosticReport($rows)
    {
        $this->dispatch($rows, LabDiagnosticReportBridge::class);
    }

    public function radiologyServiceRequest($rows)
    {
        $this->dispatch($rows, RadiologyServiceRequestBridge::class);
    }

    public function radiologyObservation($rows)
    {
        $this->dispatch($rows, RadiologyObservationBridge::class);
    }

    public function radiologyDiagnosticReport($rows)
    {
        $this->dispatch($rows, RadiologyDiagnosticReportBridge::class);
    }

    public function radiologyImagingStudy($rows)
    {
        $this->dispatch($rows, RadiologyImagingStudyBridge::class);
    }
}
