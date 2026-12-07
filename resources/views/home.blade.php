@extends('layouts.app')

@section('content')
<div class="jumbotron">
    <div class="container">
        <p>距離今年結束
            <span id="days" style="font-weight: bold;font-size: 4em;color: #ff6347;">
                {{ (int) Carbon\Carbon::now()->diffInDays(Carbon\Carbon::now()->endOfYear()) }}
            </span>天
        </p>
        <div class="mt-4 d-grid gap-2 d-md-flex justify-content-md-start">
            <a href="https://r567tw.cc/docs/site_notes" class="position-fixed end-0 top-0 m-4 btn btn-secondary" style="z-index: 1050;">架站筆記</a>
        </div>
        <div class="mt-5">
            <h3>Change Log</h3>
            <div class="mt-5">
                @foreach ($logs as $log)
                <div class="mb-5">
                    <h4 class="text-primary mb-2">{{ $log['date'] }}</h4>
                    <ul class="list-disc ps-5 text-gray-800">
                        @foreach ($log['changes'] as $change)
                        <li>{{ $change }}</li>
                        @endforeach
                    </ul>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
