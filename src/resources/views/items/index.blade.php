@extends('layouts.app')

@section('css')
<link rel="stylesheet" href="{{ asset('css/items_index.css') }}">
@endsection

@section('content')

@if (session('error'))
<div class="alert__danger">{{ session('error') }}</div>
@endif

@if (session('success'))
<div class="alert-message">{{ session('success') }}</div>
@endif

<div class="index-container">

    {{-- タブメニュー --}}
    <div class="tab-menu">
        <a href="{{ route('home') }}" class="tab {{ request('tab') !== 'mylist' ? 'tab-active' : 'tab-inactive' }}">
            おすすめ
        </a>
        <a href="{{ route('home', ['tab' => 'mylist', 'query' => request('query')]) }}"
            class="tab {{ request('tab') === 'mylist' ? 'tab-active' : 'tab-inactive' }}">
            マイリスト
        </a>
    </div>
    <hr class="tab-underline">

    @if (!empty($query))
    <p class="search-result-label">「{{ $query }}」の検索結果</p>
    @endif

    @if ($items->isEmpty())
    <p class="no-items">
        @if (!empty($query))
        該当する商品が見つかりませんでした。
        @else
        現在、商品はありません。
        @endif
    </p>
    @else
    <div class="item-grid">
        @foreach ($items as $item)
        @include('components.item_card', ['item' => $item])
        @endforeach
    </div>
    @endif

</div>
@endsection