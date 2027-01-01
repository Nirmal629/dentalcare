@foreach(['phone'=>'Phone with country code','email'=>'Email address','address'=>'Street address','city'=>'City','postal_code'=>'Postal code','doctor_limit'=>'Active doctor limit'] as $field=>$label)
<label>{{ $label }}<input name="{{ $field }}" value="{{ old($field, $detailsClinic ? data_get($detailsClinic->settings,$field) : '') }}" type="{{ $field==='email'?'email':($field==='doctor_limit'?'number':'text') }}" @if($field==='doctor_limit') min="1" max="100" @else maxlength="{{ $field==='address'?500:255 }}" @endif @if($field==='phone') placeholder="+919876543210" @endif></label>
@endforeach
