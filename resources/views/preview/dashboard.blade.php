@extends('preview.shell')
@section('title', $profile['name'])
@section('content')
@php
    $section = $profile['modules'][$module];
    $amounts = array_column($rows, 'amount');
    $max = max($amounts);
    $total = array_sum($amounts);
    $average = $module === 'projects';
    $currency = str_contains($section['metric'], '₹');
    $format = fn($n) => ($currency ? '₹' : '').number_format($n).($average ? '%' : '');
    $statuses = array_count_values(array_column($rows, 'status'));
    $colors = ['#7565ed','#1bb99f','#ed9950','#5699ee'];
    $segments = [];
    $start = 0;
    foreach (array_values($statuses) as $i => $count) {
        $end = $start + 100 * $count / count($rows);
        $segments[] = $colors[$i % count($colors)]." {$start}% {$end}%";
        $start = $end;
    }
@endphp
<main class="workspace">
    <section class="demo-bar">
        <span><b>Demo Mode</b> <span>— You are exploring LuckyForge ERP as {{ $profile['name'] }}.</span></span>
        <details class="switch">
            <summary>Switch Role <span aria-hidden="true">⌄</span></summary>
            <div class="role-list panel">
                @foreach($profiles as $key => $choice)
                    <form method="post" action="{{ route('preview.switch') }}">
                        @csrf
                        <input type="hidden" name="role" value="{{ $key }}">
                        <button data-switch="{{ $key }}" @disabled($key === $handle)>
                            <span class="icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $choice['icon'] }}"/></svg></span>
                            {{ $choice['name'] }} @if($key === $handle)<span aria-label="Current role">✓</span>@endif
                        </button>
                    </form>
                @endforeach
            </div>
        </details>
        <form action="{{ route('preview.exit') }}" method="post">@csrf<button>Exit Demo</button></form>
    </section>
    <div class="desk">
        <nav aria-label="Available modules">
            <small>VIOLET WORKS</small>
            @foreach($profile['modules'] as $key => $item)
                <a href="{{ route('preview.show', $key) }}" @if($module === $key) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $profiles[match($key){'stock','ledger'=>'inventory','finance'=>'sales','gate'=>'security','crm'=>'rep','bom'=>'production',default=>$key}]['icon'] }}"/></svg>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>
        <section class="analytics">
            <small>PUNE &amp; NASHIK · FICTIONAL DATA</small>
            <div class="heading"><h1>{{ $profile['name'] }} dashboard</h1><span class="badge">Read only</span></div>
            <section class="stats" aria-label="Module summary">
                <div class="panel"><span>{{ $average ? 'Mean progress' : $section['metric'] }}</span><strong>{{ $format($average ? $total / count($rows) : $total) }}</strong></div>
                <div class="panel"><span>Records</span><strong>{{ count($rows) }}</strong></div>
                <div class="panel"><span>Highest value</span><strong>{{ $format($max) }}</strong></div>
            </section>
            <div class="charts">
                <section class="panel">
                    <h2>{{ $section['label'] }}</h2><p>{{ $section['metric'] }} by record</p>
                    <div class="columns">
                        @foreach($rows as $row)
                            <div title="{{ $row['item'] }}"><b>{{ $format($row['amount']) }}</b>
                                <i style="height:{{ round(92*$row['amount']/max(1,$max)) }}px"></i>
                                <code>{{ $row['code'] }}</code>
                            </div>
                        @endforeach
                    </div>
                </section>
                <section class="panel">
                    <h2>Status mix</h2><p>Share of records</p>
                    <div class="distribution">
                        <div class="ring" aria-hidden="true" style="background:conic-gradient({{ implode(',', $segments) }})"><strong>{{ count($rows) }}</strong></div>
                        <ul>
                        @foreach($statuses as $label => $count)
                            <li><i style="background:{{ $colors[$loop->index % count($colors)] }}"></i>{{ $label }} <b>{{ round($count/count($rows)*100) }}%</b></li>
                        @endforeach
                        </ul>
                    </div>
                </section>
            </div>
            <section class="panel report">
                <div class="heading"><h2>{{ $section['label'] }} register</h2>
                    <input type="search" aria-label="Filter records" placeholder="Filter records" id="filter">
                </div>
                <table>
                    <thead><tr><th>Ref.</th><th>Details</th><th>Status</th><th>{{ $section['metric'] }}</th></tr></thead>
                    <tbody>
                        @foreach($rows as $row)
                            <tr class="record">
                                <td><code>{{ $row['code'] }}</code></td>
                                <td><b>{{ $row['item'] }}</b><span class="desc">{{ $row['context'] }}</span></td>
                                <td><span class="state">{{ $row['status'] }}</span></td>
                                <td>{{ $format($row['amount']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p id="empty" hidden>No matching records</p>
            </section>
        </section>
    </div>
</main>
@endsection
