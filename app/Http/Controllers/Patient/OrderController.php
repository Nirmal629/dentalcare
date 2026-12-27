<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\PatientOrder;
use App\Models\Product;
use App\Services\OrderCheckout;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function __construct(private OrderCheckout $checkout) {}

    private function context()
    {
        $org = app('currentOrganization');
        $patient = Patient::whereOrganizationId($org->id)->wherePortalUserId(auth()->id())->whereStatus('active')
            ->when($org->pivot->clinic_id, fn ($q) => $q->whereClinicId($org->pivot->clinic_id))
            ->whereHas('clinic', fn ($q) => $q->whereOrganizationId($org->id)->whereStatus('active'))->first();

        if (! $patient) {
            abort(response()->view('patient.shop-unavailable', ['organization' => $org], request()->isMethodSafe() ? 200 : 403)
                ->header('Cache-Control', 'private, no-store'));
        }

        return [$org, $patient, "cart.$org->id.$patient->id.".auth()->id()];
    }

    private function page($data)
    {
        [$organization,$patient] = $this->context();
        $clinic = Clinic::whereOrganizationId($organization->id)->findOrFail($patient->clinic_id);
        $sandbox = $this->checkout->paymentSimulationEnabledFor($organization, $clinic);
        $navItems = [['label' => 'Overview', 'url' => route('patient.home')], ['label' => 'Cart', 'url' => route('patient.cart')],
            ['label' => 'Orders', 'url' => route('patient.orders.index')]];

        return response()->view('patient.shop', $data + compact('organization', 'sandbox', 'navItems'))->header('Cache-Control', 'private, no-store');
    }

    public function cart(Request $request)
    {
        [$org,$patient,$path] = $this->context();
        $cart = session($path.'.items', []);
        if ($request->isMethod('post')) {
            $data = $request->validate(['product_id' => 'required|integer', 'quantity' => 'required|integer|min:0|max:100']);
            $id = (int) $data['product_id'];
            if ($data['quantity']) {
                $cart[$id] = (int) $data['quantity'];
                $this->checkout->quote($org, [$id => $cart[$id]]);
            } else {
                unset($cart[$id]);
            }
            session([$path => ['items' => $cart]]);

            return to_route('patient.cart');
        }
        $products = Product::whereOrganizationId($org->id)->where(fn ($q) => $q->where('is_available', true)->orWhereIn('id', array_keys($cart)))->orderBy('name')->get();
        $key = (string) Str::uuid();
        $quote = null;
        try {
            $quote = $this->checkout->quote($org, $cart);
            session([$path.'.review' => compact('key', 'quote')]);
        } catch (ValidationException $e) {
            session()->now('stockError', $e->getMessage());
        }

        return $this->page(compact('products', 'cart', 'quote', 'key', 'patient'));
    }

    public function store(Request $request)
    {
        [$org,$patient,$path] = $this->context();
        $data = $request->validate(['clinic_id' => 'required|integer', 'request_key' => 'required|uuid',
            'product_id' => 'sometimes|required|integer', 'quantity' => 'required_with:product_id|integer|min:1|max:100']);
        abort_unless((int) $data['clinic_id'] === (int) $patient->clinic_id, 404);
        $key = $data['request_key'];
        $single = isset($data['product_id']);
        $review = session($path.'.review');
        $cart = $single ? [(int) $data['product_id'] => (int) $data['quantity']] : session($path.'.items', []);
        if (! $single && $cart) {
            abort_unless(($review['key'] ?? null) === $key, 409);
        }
        $order = $this->checkout->place($org, $patient, $cart, $key, $single ? null : $review['quote'] ?? []);
        if (! $single) {
            session()->forget($path);
        }

        return $request->expectsJson() ? response()->json($order, 201, ['Cache-Control' => 'private, no-store']) : to_route('patient.orders.show', $order->reference);
    }

    private function orders()
    {
        [$org,$patient] = $this->context();

        return PatientOrder::whereOrganizationId($org->id)->wherePatientId($patient->id)->whereClinicId($patient->clinic_id)->with('items');
    }

    public function index(Request $request)
    {
        $orders = $this->orders()->latest('id')->paginate(20);

        return $request->expectsJson() ? response()->json($orders)->header('Cache-Control', 'private, no-store') : $this->page(compact('orders'));
    }

    public function show(Request $request, string $reference)
    {
        $order = $this->orders()->whereReference($reference)->firstOrFail();

        return $request->expectsJson() ? response()->json($order)->header('Cache-Control', 'private, no-store') : $this->page(compact('order'));
    }

    public function change(string $reference, string $action)
    {
        $order = $this->orders()->whereReference($reference)->firstOrFail();
        $this->checkout->transition($order->id, $action);

        return to_route('patient.orders.show', $reference);
    }
}
