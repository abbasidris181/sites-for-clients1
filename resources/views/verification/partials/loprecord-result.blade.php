@php
    $details = $verification->provider_details;
    $address = $details['address'] ?? null;
    $bvn = $verification->type === 'BVN';
    $fields = [
        'First name' => $verification->first_name,
        'Middle name' => $verification->middle_name,
        'Last name' => $verification->last_name,
        'Mobile' => $details === null ? $verification->phoneno : $details['mobile'],
        'Date of birth' => $details['dateOfBirth'] ?? $verification->dob,
        'Gender' => $details['gender'] ?? $verification->gender,
        'Address state' => $address === null ? $verification->residence_state : $address['state'],
        'Address town' => $address === null ? $verification->residence_town : $address['town'],
        'Address line' => $verification->address,
        'Address LGA' => $verification->residence_lga,
        'Address city' => $address['city'] ?? null,
        'Birth country' => $details['birthCountry'] ?? null,
        'Birth state' => $verification->state,
        'Birth LGA' => $verification->lga,
        'Title' => $verification->title,
        'Central ID' => $details['centralID'] ?? null,
        'Education level' => $details['educationallevel'] ?? null,
        'Employment status' => $details['employmentstatus'] ?? null,
        'Height' => $details['height'] ?? null,
        'Marital status' => $details['maritalstatus'] ?? null,
        'ID number' => $details['idNumber'] ?? $verification->idno,
        'Tracking ID' => $verification->trackingId,
    ];

    $fields += $bvn ? [
        'BVN' => $details['bvn'] ?? $verification->idno,
        'Phone number 1' => $details['phoneNumber1'] ?? null,
        'Email' => $verification->email,
        'Enrollment bank' => $verification->enrollment_bank,
        'State of residence' => $details['stateOfResidence'] ?? null,
        'Watchlisted' => $details['watchListed'] ?? null,
    ] : [
        'Next of kin address' => $details['nok_address1'] ?? null,
        'Next of kin first name' => $details['nok_firstname'] ?? null,
        'Next of kin state' => $details['nokState'] ?? null,
        'Religion' => $details['religion'] ?? null,
    ];
@endphp

<div class="card border mt-3">
    <div class="card-body">
        <h2 class="h5">Verification result</h2>
        <div class="row g-3">
            @if ($photo = $verification->photoUrl())
                <div class="col-sm-auto">
                    <img src="{{ $photo }}" alt="Verified identity photo" class="img-fluid rounded border" style="max-width: 10rem;">
                </div>
            @endif
            <div class="col">
                <dl class="row mb-0">
                    @foreach ($fields as $label => $value)
                        <dt class="col-sm-5">{{ $label }}</dt>
                        <dd class="col-sm-7 text-break">{{ filled($value) ? $value : '—' }}</dd>
                    @endforeach
                    <dt class="col-sm-5">Signature</dt>
                    <dd class="col-sm-7">
                        @if ($signature = $verification->signatureUrl())
                            <img src="{{ $signature }}" alt="Verified identity signature"
                                class="img-fluid rounded border" style="max-width: 10rem;">
                        @else
                            —
                        @endif
                    </dd>
                </dl>
            </div>
        </div>

        @if ($slips)
            <div class="border-top mt-3 pt-3" data-verification-slips>
                <div class="d-flex flex-wrap gap-3">
                    @foreach ($slips as $slip)
                        <button type="button" class="btn p-0 text-center" data-slip-url="{{ route($slip['route'], $verification->idno) }}"
                            data-slip-format="{{ in_array($slip['route'], ['user.standardBVN', 'user.premiumBVN'], true) ? 'html' : 'pdf' }}"
                            aria-label="Download {{ $slip['label'] }} for ₦{{ number_format($slip['price'], 2) }}">
                            <img src="{{ asset('assets/card_and_Slip/'.$slip['image']) }}" width="40" height="40" alt=""
                                class="d-block mx-auto border rounded" style="object-fit: contain; background-color: white;">
                            <span class="d-block small">{{ $slip['label'] }}</span>
                            <span class="d-block small">₦{{ number_format($slip['price'], 2) }}</span>
                        </button>
                    @endforeach
                </div>
                <p class="mt-2 mb-0" data-slip-message role="status" hidden></p>
            </div>
        @endif
    </div>
</div>
