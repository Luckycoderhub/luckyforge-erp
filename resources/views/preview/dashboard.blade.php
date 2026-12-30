@extends('preview.shell')
@section('title', $profile['name'])
@section('content')
<main class="workspace">
    <section class="banner">
        <span><b>Demo Mode</b> — You are exploring LuckyForge ERP as {{ $profile['name'] }}.</span>
        <form action="{{ route('preview.switch') }}" method="post">
            @csrf
            <select name="role" aria-label="Choose another role">
                @foreach($profiles as $key => $choice)
                    <option value="{{ $key }}" @selected($key === $handle)>{{ $choice['name'] }}</option>
                @endforeach
            </select>
            <button class="primary">Switch Role</button>
        </form>
        <form action="{{ route('preview.exit') }}" method="post">@csrf<button>Exit Demo</button></form>
    </section>
    <small>VIOLET WORKS · PUNE &amp; NASHIK · FICTIONAL DATA</small>
    <h1>{{ $profile['name'] }} dashboard</h1>
    <nav aria-label="Available modules">
        @foreach($profile['modules'] as $key => $section)
            <a href="{{ route('preview.show', $key) }}" @if($module === $key) aria-current="page" @endif>{{ $section['label'] }}</a>
        @endforeach
    </nav>
    @php
        $section = $profile['modules'][$module];
        $max = max(array_column($rows, 'amount'));
        $total = array_sum(array_column($rows, 'amount'));
        $average = $module === 'projects';
        $currency = str_contains($section['metric'], '₹');
    @endphp
    <section class="stats" aria-label="Module summary">
        <div class="panel"><span>{{ $average ? 'Mean progress' : $section['metric'] }}</span><strong>{{ $currency ? '₹' : '' }}{{ number_format($average ? $total / count($rows) : $total) }}{{ $average ? '%' : '' }}</strong></div>
        <div class="panel"><span>Records</span><strong>{{ count($rows) }}</strong></div>
        <div class="panel"><span>Top record</span><strong>{{ $rows[array_search($max, array_column($rows, 'amount'))]['code'] }}</strong></div>
    </section>
    <section class="panel report">
        <div class="heading"><div><h2>{{ $section['label'] }}</h2><p>{{ $section['metric'] }} · {{ count($rows) }} records · Read only</p></div>
        <input type="search" aria-label="Filter records" placeholder="Filter records" id="filter"></div>
        @foreach($rows as $row)
            <article class="record">
                <code>{{ $row['code'] }}</code>
                <div><b>{{ $row['item'] }}</b><span class="desc">{{ $row['context'] }}</span></div>
                <span class="state">{{ $row['status'] }}</span>
                <div class="bar"><strong>{{ number_format($row['amount']) }}</strong>
                    <meter aria-label="{{ $section['metric'] }}" min="0" max="{{ $max }}" value="{{ $row['amount'] }}"></meter>
                </div>
            </article>
        @endforeach
        <p id="empty" hidden>No matching records</p>
    </section>
</main>
@endsection
