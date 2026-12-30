@extends('preview.shell')
@section('title', 'Live Demo')
@section('content')
<main class="tour">
    <section class="hero">
        <div>
            <div class="badge">Interactive Demo</div>
            <h1>From factory floor<br>to <em>final invoice.</em></h1>
            <p>Step inside Violet Works, a fictional Indian manufacturer. Follow production, check inventory and trace an order through delivery and payment.</p>
            @if(isset($profiles['admin']))
                @include('preview.enter')
            @else
                <p role="status">The interactive demo is currently unavailable.</p>
            @endif
        </div>
        <svg class="factory" viewBox="0 0 470 372" role="img" aria-label="Illustration of the Violet Works factory">
            <defs>
                <pattern id="grid" width="64" height="32" patternUnits="userSpaceOnUse"><path d="M0 0L64 32M64 0L0 32" stroke="#b7b5ff" opacity=".18"/></pattern>
                <linearGradient id="deck"><stop stop-color="#7065ee"/><stop offset="1" stop-color="#343583"/></linearGradient>
                <g id="block">
                    <path fill="#8375ee" d="M0 0l118 59v70L0 70Z"/>
                    <path fill="#5143b4" d="M118 59l65-33v70l-65 33Z"/>
                    <path fill="#c1baff" d="M0 0l65-33 118 59-65 33Z"/>
                    <path fill="#e7e6ff" d="M0 0l65-33v33L0 33Z"/>
                    <path fill="#9890ff" d="M65-33l118 59v33L65 0Z"/>
                    <path fill="#ddd9ff" d="M0 0l65-33 118 59-65 33Z"/>
                    <path fill="#292467" d="M118 59l65-33v23l-65 33Z"/>
                    <path stroke="#77f3d4" stroke-width="10" stroke-dasharray="11 3" d="M124 67l56-28"/>
                </g>
            </defs>
            <rect width="470" height="372" fill="url(#grid)"/>
            <path fill="#454194" d="M29 225l207-104 206 104v20L236 349 29 245Z"/>
            <path fill="url(#deck)" stroke="#ad9eff" d="M29 225l207-104 206 104-206 104Z"/>
            <path stroke="#68f9d5" stroke-width="3" fill="none" d="M31 235l205 104 204-104"/>
            @foreach([0,43] as $x)
                <g transform="translate({{ 233+$x }} {{ 54+$x/2 }})">
                    <path fill="#9186ff" d="M0 0l18 9v113L0 113Z"/><path fill="#5b50cd" d="M18 9l18-9v113l-18 9Z"/>
                    <path fill="#cac4ff" d="M0 0l18-9 18 9-18 9Z"/>
                    <path stroke="#73f0cd" stroke-width="7" fill="none" d="M0 17l18 9 18-9"/>
                </g>
            @endforeach
            <use href="#block" x="216" y="131"/><use href="#block" x="151" y="164"/><use href="#block" x="86" y="197"/>
            <path fill="#363279" d="M86 197l118 59-118-37Z"/>
            <path d="M96 224l95 47" stroke="#8dffdd" stroke-width="15" stroke-dasharray="14 4"/>
            <path d="M232 313l-16-8 104-52 17 8Z" fill="#b3adff"/>
            @foreach([0,30,60] as $x)
                <g transform="translate({{ 261+$x }} {{ 274-$x/2 }})">
                    <path fill="#72edd1" d="M0 0l14-7 14 7v15l-14 7-14-7Z"/>
                    <path fill="#32ab9b" d="M14 7l14-7v15l-14 7Z"/>
                    <path fill="#c4ffed" d="M0 0l14-7 14 7-14 7Z"/>
                </g>
            @endforeach
        </svg>
    </section>
    @if(isset($profiles['admin']))
        <div class="tour-steps">
            <article class="panel"><small>01 / OPERATIONS</small><h2>Start with work orders</h2><p>Compare production batches across Pune and Nashik.</p></article>
            <article class="panel"><small>02 / NAVIGATION</small><h2>{{ count($profiles['admin']['modules']) }} connected reports</h2><p>Open Sales orders, then look for the same order number in Invoices.</p></article>
            <article class="panel"><small>03 / PERSPECTIVES</small><h2>{{ count($profiles) }} ways to explore</h2><p>Use Switch Role to see what each team can access.</p></article>
        </div>
    @endif
    <a href="{{ route('login') }}">Staff sign-in →</a>
</main>
@endsection
