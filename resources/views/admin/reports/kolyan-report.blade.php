@extends('layouts.admin')
@section('title', 'কল্যাণ রিপোর্ট')
@section('breadcrumb')
<div class="codex-breadcrumb">
    <div class="breadcrumb-contain">
        <div class="left-breadcrumb">
            <ul class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><h1>Dashboard</h1></a></li>
                <li class="breadcrumb-item active"><a href="javascript:void(0);">কল্যাণ রিপোর্ট</a></li>
            </ul>
        </div>
        <div class="right-breadcrumb">
            <ul>
                <li><div class="bread-wrap"><i class="fa fa-clock-o"></i></div><span class="liveTime"></span></li>
                <li><div class="bread-wrap"><i class="fa fa-calendar"></i></div><span class="getDate"></span></li>
            </ul>
        </div>
    </div>
</div>
@endsection
@section('content')
<style>
    .kolyan-report-member {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 220px;
    }

    .kolyan-report-avatar {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        object-fit: cover;
        flex: 0 0 44px;
    }

    .kolyan-report-avatar-placeholder {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #e9ecef;
        color: #6c757d;
        font-size: 18px;
    }
</style>
<div class="theme-body common-dash" data-simplebar>
    <div class="custom-container">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">কল্যাণ রিপোর্ট - {{ $filters['year'] }}</h4>
                        <a
                            href="{{ route('reports.kolyan.pdf', ['member' => $filters['search'], 'year' => $filters['year']]) }}"
                            class="btn btn-success btn-md"
                            target="_blank"
                            rel="noopener"
                        >PDF ডাউনলোড</a>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="{{ route('reports.kolyan') }}" class="row align-items-end">
                            <div class="col-12 col-md-6 mb-10">
                                <label for="memberSearch">সদস্য খুঁজুন</label>
                                <input
                                    type="search"
                                    class="form-control"
                                    id="memberSearch"
                                    name="member"
                                    value="{{ $filters['search'] }}"
                                    placeholder="নাম / কল্যাণ আইডি / ফোন"
                                >
                            </div>
                            <div class="col-6 col-md-2 mb-10">
                                <label for="reportYear">বছর</label>
                                <input
                                    type="number"
                                    class="form-control"
                                    id="reportYear"
                                    name="year"
                                    min="1"
                                    max="9999"
                                    value="{{ $filters['year'] }}"
                                >
                            </div>
                            <div class="col-auto mb-10">
                                <button type="submit" class="btn btn-primary btn-md">খুঁজুন</button>
                                @if ($filters['search'] !== '' || $filters['year'] !== now()->year)
                                    <a href="{{ route('reports.kolyan') }}" class="btn btn-outline-secondary btn-md">রিসেট</a>
                                @endif
                            </div>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>SL</th>
                                        <th>ছবি, নাম ও কল্যাণ আইডি</th>
                                        <th>কল্যাণ পরিমাণ</th>
                                        @foreach ($months as $monthName)
                                            <th>{{ $monthName }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($rows as $row)
                                        <tr>
                                            <td>{{ $members->firstItem() + $loop->index }}</td>
                                            <td>
                                                <div class="kolyan-report-member">
                                                    @if ($row['member']->image)
                                                        <img
                                                            class="kolyan-report-avatar"
                                                            src="{{ asset('storage/' . $row['member']->image) }}"
                                                            alt="{{ $row['member']->name }}"
                                                        >
                                                    @else
                                                        <span class="kolyan-report-avatar kolyan-report-avatar-placeholder" aria-hidden="true">
                                                            <i class="fa fa-user"></i>
                                                        </span>
                                                    @endif
                                                    <span>
                                                        {{ $row['member']->name }}<br>
                                                        <small>{{ $row['member']->kollan_id }}</small>
                                                    </span>
                                                </div>
                                            </td>
                                            <td>৳{{ number_format($row['total'], 2) }}</td>
                                            @foreach ($months as $monthNumber => $monthName)
                                                <td>
                                                    @if ($row['monthlyAmounts'][$monthNumber] !== null)
                                                        {{ number_format($row['monthlyAmounts'][$monthNumber], 2) }}
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="15" class="text-center">এই বছরে কোনো কল্যাণ রেকর্ড পাওয়া যায়নি</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        {{ $members->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
