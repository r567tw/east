@extends('layouts.app')

@section('content')
<div class="jumbotron">
    <div class="container">
        <div class="mt-5">
            <h1>Change Log</h1>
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
