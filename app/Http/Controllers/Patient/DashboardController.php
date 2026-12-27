<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\AppointmentRequest;
use App\Models\Consultation;
use App\Models\Organization;
use App\Services\IntegrationManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    private function visits(Organization $organization): Builder
    {
        return AppointmentRequest::where('organization_id', $organization->id)
            ->when($organization->pivot->clinic_id, fn ($q, $id) => $q->where('clinic_id', $id))
            ->whereHas('clinic', fn ($q) => $q->where('organization_id', $organization->id)->where('status', 'active'))
            ->whereHas('patient', fn ($q) => $q->where('portal_user_id', auth()->id())
                ->where('organization_id', $organization->id)->where('status', 'active')
                ->whereColumn('patients.clinic_id', 'appointment_requests.clinic_id'));
    }

    private function records(Organization $organization): Builder
    {
        return Consultation::where('organization_id', $organization->id)
            ->where('status', 'completed')->whereNotNull('completed_at')
            ->whereIn('appointment_request_id', $this->visits($organization)->where('status', 'completed')
                ->whereColumn('appointment_requests.clinic_id', 'consultations.clinic_id')->select('id'))
            ->with(['appointmentRequest', 'doctor', 'clinic']);
    }

    public function printConsultation(int $consultation)
    {
        $organization = app('currentOrganization');
        $record = $this->records($organization)->findOrFail($consultation);

        return response()->view('patient.consultation-print', [
            'organization' => $organization, 'consultation' => $record,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function __invoke(string $section = 'overview')
    {
        $organization = app('currentOrganization');
        $pages = [
            'overview' => 'Overview', 'appointments' => 'Appointments', 'consultations' => 'Consultations',
            'treatments' => 'Treatment history', 'prescriptions' => 'Prescriptions', 'invoices' => 'Invoices',
            'products' => 'Products',
        ];
        $navItems = [];
        foreach ($pages as $key => $label) {
            $navItems[] = ['label' => $label, 'active' => $key === $section,
                'url' => $key === 'overview' ? route('patient.home') : route('patient.section', $key)];
        }
        $navItems[] = ['label' => 'Orders', 'url' => route('patient.orders.index')];
        $navItems[] = ['label' => 'Public website', 'url' => route('home')];
        $heading = $pages[$section];
        $data = compact('organization', 'section', 'heading', 'navItems');

        if (in_array($section, ['overview', 'invoices'])) {
            $data['billing'] = $this->visits($organization)->where('status', 'completed')
                ->where(fn ($q) => $q->whereNotNull('charge_paise')->orWhereHas('payment'))
                ->with(['clinic', 'payment'])->latest('id')->paginate(10);
            $integrations = app(IntegrationManager::class);
            $data['billing']->getCollection()->each(function (AppointmentRequest $visit) use ($integrations, $organization): void {
                $visit->setAttribute('simulation_checkout_enabled',
                    $integrations->simulationEnabledFor($organization, 'razorpay', $visit->clinic));
            });
        }
        if ($section === 'invoices') {
            $data['invoices'] = DB::table('product_invoices')->where('organization_id', $organization->id)
                ->whereIn('appointment_request_id', $this->visits($organization)
                    ->whereColumn('appointment_requests.patient_id', 'product_invoices.patient_id')
                    ->whereColumn('appointment_requests.clinic_id', 'product_invoices.clinic_id')->select('id'))
                ->latest('id')->paginate(10, ['*'], 'sales')->withQueryString();
        }
        if ($section === 'appointments') {
            $data['appointments'] = $this->visits($organization)->with(['clinic', 'doctor'])
                ->latest('preferred_date')->latest('id')->paginate(15);
            $data['clinics'] = $organization->clinics()->where('status', 'active')
                ->when($organization->pivot->clinic_id, fn ($q, $id) => $q->whereKey($id))->get();
        }
        if (in_array($section, ['consultations', 'prescriptions', 'treatments'])) {
            $data['records'] = $this->records($organization)
                ->when($section === 'prescriptions', fn ($q) => $q->where(fn ($query) =>
                    $query->whereJsonLength('prescription_items', '>', 0)->orWhere('medicines', '<>', '')))
                ->when($section === 'treatments', fn ($q) => $q->whereJsonLength('treatment_items', '>', 0))
                ->latest('completed_at')->latest('id')->paginate(10);
        }

        return response()->view('patient.dashboard', $data)->header('Cache-Control', 'private, no-store');
    }
}
