Nueva solicitud recibida en la web de Selecto Asesores

Tipo:      {!! $datos['tipo'] ?? '—' !!}
Origen:    {!! $datos['origen'] ?? '—' !!}
Nombre:    {!! $datos['nombre'] ?? '—' !!}
Teléfono:  {!! $datos['telefono'] ?? '—' !!}
Email:     {!! $datos['email'] ?? '—' !!}
Motivo:    {!! $datos['motivo'] ?? '—' !!}
@if (! empty($datos['actividad']))
Actividad: {!! $datos['actividad'] !!}
@endif
@if (! empty($datos['fecha']))
Fecha preferida: {!! $datos['fecha'] !!}
@endif
@if (! empty($datos['utm']))
UTM:       {!! $datos['utm'] !!}
@endif

@if (! empty($datos['mensaje']))
Mensaje:
{!! $datos['mensaje'] !!}
@endif

Consentimiento informado (política de privacidad) aceptado: {!! $datos['consentimiento'] ?? '—' !!}
