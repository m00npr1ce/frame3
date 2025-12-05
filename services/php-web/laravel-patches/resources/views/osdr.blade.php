@extends('layouts.app')

@section('content')
<style>
  .osdr-container {
    background: rgba(22, 28, 42, 0.6);
    border-radius: 8px;
    padding: 1.5rem;
    margin-bottom: 2rem;
  }
  .osdr-header {
    color: #d9e4ff;
    margin-bottom: 1rem;
    font-weight: 600;
  }
  .osdr-source {
    color: #9fc1ff;
    font-size: 0.875rem;
    margin-bottom: 1.5rem;
    padding: 0.5rem;
    background: rgba(255,255,255,.03);
    border-radius: 4px;
    border-left: 3px solid #7bd7ff;
  }
  .osdr-table {
    background: #161c2a;
    border-radius: 6px;
    overflow: hidden;
  }
  .osdr-table table {
    margin-bottom: 0;
  }
  .osdr-table thead th {
    background: rgba(123,215,255,.1) !important;
    color: #7bd7ff !important;
    font-weight: 600;
    padding: 0.75rem 0.5rem;
    border-bottom: 2px solid rgba(123,215,255,.3);
  }
  .osdr-table tbody td {
    padding: 0.75rem 0.5rem;
    vertical-align: middle;
    border-color: rgba(255,255,255,.08);
  }
  .osdr-table tbody tr:hover {
    background-color: rgba(123,215,255,.08) !important;
    transition: background-color 0.2s;
  }
  .osdr-link {
    color: #7bd7ff !important;
    text-decoration: none;
    font-weight: 500;
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    background: rgba(123,215,255,.1);
    transition: all 0.2s;
  }
  .osdr-link:hover {
    color: #e9f4ff !important;
    background: rgba(123,215,255,.2);
    transform: translateY(-1px);
  }
  .osdr-btn {
    background: rgba(255,255,255,.08);
    border-color: rgba(255,255,255,.2);
    color: #d9e4ff;
    transition: all 0.2s;
  }
  .osdr-btn:hover {
    background: rgba(123,215,255,.2);
    border-color: #7bd7ff;
    color: #e9f4ff;
  }
  .osdr-json {
    background: #0f1117;
    border: 1px solid rgba(123,215,255,.2);
    border-radius: 4px;
    padding: 1rem;
    margin: 0.5rem 0;
    color: #b4c0e0;
    font-size: 0.85rem;
    line-height: 1.6;
  }
  .osdr-json pre {
    margin: 0;
    color: #b4c0e0;
    font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
  }
  .osdr-title-cell {
    max-width: 420px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    color: #e9eefc;
  }
  .osdr-empty {
    color: #9fc1ff !important;
    padding: 2rem !important;
    font-style: italic;
  }
</style>

<div class="container py-4">
  <div class="osdr-container">
    <h3 class="osdr-header">NASA OSDR</h3>
    <div class="osdr-source">
      <strong>Источник:</strong> <code style="color: #7bd7ff;">{{ $src }}</code>
    </div>

    <div class="table-responsive osdr-table">
    <table class="table table-sm table-striped align-middle">
      <thead>
        <tr>
          <th>#</th>
          <th>dataset_id</th>
          <th>title</th>
          <th>REST_URL</th>
          <th>updated_at</th>
          <th>inserted_at</th>
          <th>raw</th>
        </tr>
      </thead>
      <tbody>
      @forelse($items as $row)
        <tr>
            <td><strong style="color: #7bd7ff;">{{ $row['id'] }}</strong></td>
            <td><code style="color: #b4c0e0;">{{ $row['dataset_id'] ?? '—' }}</code></td>
            <td class="osdr-title-cell" title="{{ $row['title'] ?? '—' }}">
            {{ $row['title'] ?? '—' }}
          </td>
          <td>
            @if(!empty($row['rest_url']))
                <a href="{{ $row['rest_url'] }}" target="_blank" rel="noopener" class="osdr-link">открыть</a>
              @else 
                <span class="text-muted">—</span>
              @endif
          </td>
            <td><small style="color: #b4c0e0;">{{ $row['updated_at'] ?? '—' }}</small></td>
            <td><small style="color: #b4c0e0;">{{ $row['inserted_at'] ?? '—' }}</small></td>
          <td>
              <button class="btn btn-sm osdr-btn" data-bs-toggle="collapse" data-bs-target="#raw-{{ $row['id'] }}-{{ md5($row['dataset_id'] ?? (string)$row['id']) }}">JSON</button>
          </td>
        </tr>
        <tr class="collapse" id="raw-{{ $row['id'] }}-{{ md5($row['dataset_id'] ?? (string)$row['id']) }}">
          <td colspan="7">
              <div class="osdr-json">
                <pre style="max-height:260px;overflow:auto">{{ json_encode($row['raw'] ?? [], JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) }}</pre>
              </div>
          </td>
        </tr>
      @empty
          <tr><td colspan="7" class="text-center osdr-empty">нет данных</td></tr>
      @endforelse
      </tbody>
    </table>
    </div>
  </div>
</div>
@endsection
