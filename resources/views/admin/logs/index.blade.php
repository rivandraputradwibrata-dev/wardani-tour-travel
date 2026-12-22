@extends('layouts.admin')

@section('title', 'Log Aktivitas')
@section('topbar-title', 'Log Aktivitas')
@section('topbar-desc', 'Audit jejak perubahan sistem dan aktivitas pengguna.')

@section('content')
<div class="admin-card" data-reveal>
    <form class="filter-bar" method="get" action="{{ route('admin.logs') }}">
        <div class="filter-inputs">
            <input type="text" id="adminSearch" name="q" value="{{ $q }}" placeholder="Cari deskripsi / user / entity…">
            @if(request()->boolean('search'))
                <input type="hidden" name="search" value="1">
            @endif
            <select name="action" id="actionFilterSelect">
                <option value="">Semua aksi</option>
                @foreach($actions as $action)
                    <option value="{{ $action }}" @selected($actionFilter === $action)>{{ $action }}</option>
                @endforeach
            </select>
        </div>
    </form>

    @if($logs->isEmpty())
        <p class="muted">Belum ada log aktivitas.</p>
    @else
        <div class="table-wrap">
        <table class="admin-table">
            <thead><tr>
                <th>Waktu</th>
                <th>Aksi</th>
                <th>Entity</th>
                <th>Deskripsi</th>
                <th>User</th>
                <th>IP</th>
            </tr></thead>
            <tbody>
                @foreach($logs as $log)
                    <tr>
                        <td class="small muted log-time">{{ $log->created_at->format('d M Y H:i') }}</td>
                        <td><span class="chip chip-light">{{ $log->action }}</span></td>
                        <td class="small">{{ $log->entity }}{{ $log->entity_id ? ' #' . $log->entity_id : '' }}</td>
                        <td class="small">{{ $log->description }}</td>
                        <td class="small">{{ $log->user_name }}</td>
                        <td class="small muted">{{ $log->ip_address }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>

        @if($logs->hasPages())
            <div class="pagination">
                @if($logs->onFirstPage())
                    <span class="disabled">Prev</span>
                @else
                    <a href="{{ $logs->previousPageUrl() }}">Prev</a>
                @endif
                <span class="current">Hal. {{ $logs->currentPage() }}</span>
                @if($logs->hasMorePages())
                    <a href="{{ $logs->nextPageUrl() }}">Next</a>
                @else
                    <span class="disabled">Next</span>
                @endif
            </div>
        @endif
    @endif
</div>
@endsection
