@extends('layouts.dashboard')

@section('title', 'NIN Validation Request')

@section('content')
    <div class="row">
        <div class="mb-3 mt-1">
            <h4 class="mb-1">Welcome back, {{ auth()->user()->name ?? 'User' }} 👋</h4>
        </div>
        <div class="col-lg-12 grid-margin d-flex flex-column">
            <div class=" grid-margin stretch-card col-md-12   grid-margin stretch-card ">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">NIN Validation Request</h4>
                        {{-- <p class="card-description">Send your nin validation request </p> --}}
                        <ul class="nav nav-tabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <a class="nav-link active" id="new-tab" data-bs-toggle="tab" href="#new-1" role="tab"
                                    aria-controls="new-1" aria-selected="true">New</a>
                            </li>
                        </ul>
                        <div class="tab-content">
                            <div class="tab-pane fade show active" id="new-1" role="tabpanel" aria-labelledby="new-tab">

                                @if (session('success'))
                                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                                        {{ session('success') }}
                                    </div>
                                @endif

                                @if (session('error'))
                                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                        {{ session('error') }}
                                    </div>
                                @endif

                                @if ($errors->any())
                                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                        <ul>
                                            @foreach ($errors->all() as $error)
                                                <li>{{ $error }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                                <div class="row text-center">
                                    <div class="col-md-4">
                                        @if ($ServiceFee)
                                            <form name="validation-form" id="validation-form" method="POST"
                                                action="{{ route('user.nin-validation-request') }}">
                                                @csrf
                                                <div class="mb-3 row">

                                                    <div class="col-md-12 mt-2">
                                                        <div class="row">
                                                            <div class="col-md-12  mt-2 mb-0">
                                                                <p class="form-label">NIN Number</p>
                                                                <input type="text" id="nin_number" name="nin_number"
                                                                    placeholder="11-digit NIN"
                                                                    maxlength="11" class="form-control" required />
                                                            </div>
                                                            <div class="col-md-12  mt-2 mb-0">
                                                                <label for="description" class="form-label">Reason (optional)</label>
                                                                <textarea id="description" name="description" class="form-control" placeholder="Explain why you need NIN validation">{{ old('description') }}</textarea>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-xl-12 col-lg-12 col-md-12 col-sm-12 mt-1 mb-2">

                                                    <small class="text-danger">N.B: VALIDATIONS TAKE UP TO 24-96HRS !
                                                    </small><br />

                                                    <p class="fw-bold mt-2"> Service Fee:
                                                        &#x20A6;{{ number_format($ServiceFee->amount, 2) }}</p>

                                                </div>
                                                <button type="submit" id="submit" name="submit" class="btn btn-primary"><i
                                                        class="las la-share"></i> Submit
                                                    Request (₦ {{ $ServiceFee->amount}})
                                                </button>
                                            </form>
                                        @else
                                            <p class="alert alert-warning" role="status">
                                                NIN validation is currently unavailable.
                                            </p>
                                        @endif
                                    </div>
                                    <div class="col-md-8">
                                        @if (!$validations->isEmpty())
                                            @php
                                                $serialNumber = 1;
                                            @endphp
                                            <div class="table-responsive">
                                                <table class="table text-nowrap" style="background:#fafafc !important">
                                                    <thead>
                                                        <tr class="table-primary">
                                                            <th width="5%" scope="col">ID</th>
                                                            <th scope="col">Reference No.</th>
                                                            <th scope="col">NIN Number.</th>
                                                            <th scope="col" class="text-center">Status</th>
                                                            <th scope="col">Reason</th>
                                                            <th scope="col">Query</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @php $i = 1; @endphp
                                                        @foreach ($validations as $data)
                                                            <tr>
                                                                <th scope="row">{{ $serialNumber++ }}</th>
                                                                <td>{{ $data->refno }}</td>
                                                                <td>{{ $data->nin_number }}</td>
                                                                <td class="text-center">
                                                                   @if ($data->resp_code == '200')
                                                                            <span
                                                                                class="badge bg-success">Sucessful</span>
                                                                        @elseif ($data->resp_code == '400')
                                                                            <span
                                                                                class="badge bg-danger">Failed</span>
                                                                        @elseif ($data->resp_code == '100')
                                                                            <span
                                                                                class="badge bg-warning">Pending</span>
                                                                        @else
                                                                            <span class="badge bg-primary">
                                                                                Processing
                                                                            </span>
                                                                        @endif
                                                                </td>
                                                                <td class="text-center">
                                                                    <button type="button"
                                                                        class="btn btn-light btn-sm"
                                                                        data-bs-toggle="modal"
                                                                        data-bs-target="#reasonModal"
                                                                        data-content="{{ $data->description }}">
                                                                        <i class="bi bi-chat-left-text"></i>
                                                                    </button>
                                                                </td>
                                                                <td class="text-center">
                                                                    @if($data->reason)
                                                                        <button type="button"
                                                                            class="btn btn-primary btn-sm"
                                                                            data-bs-toggle="modal"
                                                                            data-bs-target="#queryModal"
                                                                            data-content="{{ $data->reason }}">
                                                                            <i class="bi bi-eye"></i>
                                                                        </button>
                                                                    @else
                                                                        <span class="text-muted small">None</span>
                                                                    @endif
                                                                </td>

                                                            </tr>
                                                            @php $i++ @endphp
                                                        @endforeach

                                                    </tbody>
                                                </table>
                                            </div>
                                        @else
                                            <center><img width="65%"
                                                    src="{{ asset('assets/images/no-transaction.gif') }}" alt="">
                                            </center>
                                            <p class="text-center fw-semibold  fs-15"> No Request
                                                Available!</p>
                                        @endif
                                    </div>

                                      <!-- Reason Modal -->
                                    <div class="modal fade" id="reasonModal" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h6 class="modal-title">Your Reason</h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="content-area" style="max-height: 300px; overflow-y: auto;"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                      <!-- Query Modal -->
                                      <div class="modal fade" id="queryModal" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h6 class="modal-title">Admin Query/Reply</h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="content-area" style="max-height: 300px; overflow-y: auto;"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('scripts')
<script>
    $(document).ready(function() {
        $('#reasonModal, #queryModal').on('show.bs.modal', function(event) {
            var button = $(event.relatedTarget);
            var content = button.data('content');
            $(this).find('.content-area').html(content || 'No information available.');
        });
    });
</script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('validation-form');
            const submitButton = document.getElementById('submit');

            if (form && submitButton) {
                form.addEventListener('submit', function() {
                    submitButton.disabled = true;
                    submitButton.innerText = 'Processing...';
                });
            }
        });
    </script>
@endpush
