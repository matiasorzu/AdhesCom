{{-- Barra de avance: unidades vendidas sobre el total, sin extraordinarias. --}}
<div class="d-flex justify-content-between small mb-1">
    <span>{{ $resumen['vendidas'] }} de {{ $resumen['total'] }} unidades vendidas</span>
    <span class="fw-semibold">{{ $resumen['porcentaje'] }} %</span>
</div>
<div class="progress" role="progressbar" aria-label="Avance de la recaudación"
    aria-valuenow="{{ $resumen['porcentaje'] }}" aria-valuemin="0" aria-valuemax="100" style="height: 1.25rem;">
    <div class="progress-bar bg-success" style="width: {{ $resumen['porcentaje'] }}%"></div>
</div>
