@extends('layouts.admin')
@section('title', 'SMS Balance')

@section('breadcrumb')
<div class="codex-breadcrumb">
    <div class="breadcrumb-contain">
        <div class="left-breadcrumb">
            <ul class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><h1>SMS ব্যালেন্স</h1></a></li>
                <li class="breadcrumb-item active"><a href="javascript:void(0);">BDBulkSMS</a></li>
            </ul>
        </div>
    </div>
</div>
@endsection

@section('content')
<div class="theme-body">
    <div class="custom-container">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h4>SMS Gateway তথ্য</h4>
                    <p class="mb-0">BDBulkSMS অ্যাকাউন্টের ব্যালেন্স ও ব্যবহার</p>
                </div>
                <form method="GET" action="{{ route('sms.balance') }}" class="d-flex align-items-end gap-2">
                    <div class="form-group mb-0">
                        <label for="month">মাস নির্বাচন</label>
                        <input id="month" name="month" type="month" class="form-control" value="{{ $month }}">
                    </div>
                    <button type="submit" class="btn btn-primary">তথ্য দেখুন</button>
                </form>
            </div>
            <div class="card-body">
                @if($error)
                    <div class="alert alert-warning" role="alert">{{ $error }}</div>
                @else
                    <div class="row">
                        <div class="col-12 col-sm-6 col-lg-3 mb-3">
                            <div class="card project-status glass-accent-violet h-100">
                                <div class="card-header"><h6>বর্তমান ব্যালেন্স</h6></div>
                                <div class="card-body"><h4>{{ $metrics['balance'] ?? '-' }}</h4></div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-3 mb-3">
                            <div class="card project-status h-100">
                                <div class="card-header"><h6>SMS রেট</h6></div>
                                <div class="card-body"><h4>{{ $metrics['rate'] ?? '-' }}</h4></div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-3 mb-3">
                            <div class="card project-status h-100">
                                <div class="card-header"><h6>মেয়াদ শেষ</h6></div>
                                <div class="card-body"><h4>{{ $metrics['expiry'] ?? '-' }}</h4></div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-3 mb-3">
                            <div class="card project-status h-100">
                                <div class="card-header"><h6>টোকেন থেকে মোট SMS</h6></div>
                                <div class="card-body"><h4>{{ $metrics['token_total'] ?? '-' }}</h4></div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-3 mb-3">
                            <div class="card project-status h-100">
                                <div class="card-header"><h6>অ্যাকাউন্ট থেকে মোট SMS</h6></div>
                                <div class="card-body"><h4>{{ $metrics['account_total'] ?? '-' }}</h4></div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-3 mb-3">
                            <div class="card project-status h-100">
                                <div class="card-header"><h6>নির্বাচিত মাসে অ্যাকাউন্ট SMS</h6></div>
                                <div class="card-body"><h4>{{ $metrics['account_month'] ?? '-' }}</h4></div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-3 mb-3">
                            <div class="card project-status h-100">
                                <div class="card-header"><h6>নির্বাচিত মাসে টোকেন SMS</h6></div>
                                <div class="card-body"><h4>{{ $metrics['token_month'] ?? '-' }}</h4></div>
                            </div>
                        </div>
                    </div>
                    <p class="text-muted mb-0">প্রতিবার পৃষ্ঠা খোলার সময় গেটওয়ে থেকে সরাসরি সর্বশেষ তথ্য আনা হয়।</p>
                @endif
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header">
                <h4>একটি Test SMS পাঠান</h4>
                <p class="mb-0">নির্বাচিত খেদমতের একই SMS template শুধু আপনার দেওয়া একটি নম্বরে পাঠাবে। এটি বাস্তব SMS এবং charge হতে পারে।</p>
                <p class="text-warning mb-0">Test ও bulk SMS—দুটিই বর্তমান package-এর GreenWeb endpoint ব্যবহার করবে; এটি BDBulkSMS balance API endpoint থেকে আলাদা।</p>
            </div>
            <div class="card-body">
                @if($smsTestRecords->isEmpty())
                    <div class="alert alert-info mb-0">Test করার মতো খেদমত SMS record পাওয়া যায়নি।</div>
                @else
                    <form method="POST" action="{{ route('sms.test-send') }}" id="smsTestForm">
                        @csrf
                        <div class="form-group">
                            <label for="smsTestKhedmot">SMS template-এর নমুনা</label>
                            <select class="form-control" id="smsTestKhedmot" name="khedmot_id" required>
                                <option value="">নমুনা খেদমত নির্বাচন করুন</option>
                                @foreach($smsTestRecords as $khedmot)
                                    <option
                                        value="{{ $khedmot->id }}"
                                        data-message="{{ $smsTestMessages[$khedmot->id] }}"
                                        {{ old('khedmot_id') == $khedmot->id ? 'selected' : '' }}
                                    >
                                        {{ $khedmot->member->name }} — {{ $khedmot->date }} — {{ $khedmot->program->name ?? 'অন্যান্য' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('khedmot_id')
                                <div class="text-danger mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label for="smsTestPhone">আপনার test নম্বর</label>
                            <input
                                class="form-control"
                                id="smsTestPhone"
                                name="phone"
                                type="tel"
                                value="{{ old('phone') }}"
                                maxlength="20"
                                placeholder="যে নম্বরে SMS test করবেন"
                                required
                            >
                            @error('phone')
                                <div class="text-danger mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label for="smsTestPreview">পাঠানো হবে এমন SMS</label>
                            <textarea class="form-control" id="smsTestPreview" rows="4" readonly></textarea>
                        </div>
                        <button class="btn btn-primary" type="submit">একটি Test SMS পাঠান</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('script')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('smsTestForm');
        const select = document.getElementById('smsTestKhedmot');
        const preview = document.getElementById('smsTestPreview');

        if (!form || !select || !preview) {
            return;
        }

        function updatePreview() {
            const option = select.options[select.selectedIndex];
            preview.value = option ? option.dataset.message || '' : '';
        }

        select.addEventListener('change', updatePreview);
        updatePreview();

        form.addEventListener('submit', function (event) {
            if (!window.confirm('এটি একটি বাস্তব SMS পাঠাবে এবং charge হতে পারে। চালিয়ে যাবেন?')) {
                event.preventDefault();
            }
        });
    });
</script>
@endpush
