<?php
$pageTitle = "Agenda";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';

$pdo = getDBConnection();
$clientes = $pdo->query("SELECT id, nombre, telefono FROM clientes ORDER BY nombre ASC")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1 text-dark-theme">Agenda de Citas e Ingresos</h3>
    </div>
    <div class="d-flex gap-2 page-header-actions">
        <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#modalNuevaCita">
            <i class="fa-solid fa-calendar-plus me-1"></i> Agendar Cita
        </button>
    </div>
</div>

<div class="card card-custom border-0 p-3 mb-4 shadow-sm">
    <div class="d-flex align-items-center gap-4 flex-wrap small">
        <div class="d-flex align-items-center gap-2">
            <span class="d-inline-block rounded-circle legend-dot-red"></span>
            <span>Citas Agendadas</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="d-inline-block rounded-circle legend-dot-dark"></span>
            <span>Entregas de Motos en Taller</span>
        </div>
    </div>
</div>

<div class="card card-custom border-0 shadow-sm p-4 mb-4">
    <div id="calendar"></div>
</div>

<!-- Modal: Agendar Cita -->
<div class="modal fade" id="modalNuevaCita" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header modal-header-custom">
                <h5 class="modal-title fw-bold">
                    <i class="fa-solid fa-calendar-plus text-danger me-2"></i> Agendar Cita de Moto
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formCita">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Cliente Registrado (Opcional)</label>
                        <select class="form-select" id="citaClienteSelect">
                            <option value="">-- Cliente nuevo / Escribir abajo --</option>
                            <?php foreach ($clientes as $cli): ?>
                                <option value="<?= $cli['id'] ?>" data-nombre="<?= e($cli['nombre']) ?>" data-tel="<?= e($cli['telefono']) ?>">
                                    <?= e($cli['nombre']) ?> (<?= e($cli['telefono']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-7">
                            <label class="form-label small fw-bold">Nombre del Cliente <span class="text-danger">*</span></label>
                            <input type="text" name="nombre_cliente" id="citaNombreCliente" class="form-control" required placeholder="Ej. Juan Pérez">
                        </div>
                        <div class="col-12 col-sm-5">
                            <label class="form-label small fw-bold">Teléfono / WhatsApp</label>
                            <input type="text" name="telefono" id="citaTelefono" class="form-control" placeholder="Ej. 7000-0000">
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-8">
                            <label class="form-label small fw-bold">Moto (Marca y Modelo)</label>
                            <input type="text" name="moto_descripcion" id="citaMoto" class="form-control" placeholder="Ej. Pulsar NS200">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label small fw-bold">Placa</label>
                            <input type="text" name="placa" id="citaPlaca" class="form-control text-uppercase" placeholder="M 123-456">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Fecha y Hora <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="fecha_hora" id="citaFechaHora" class="form-control" required value="<?= date('Y-m-d\TH:00', strtotime('+2 hours')) ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Trabajo o Falla <span class="text-danger">*</span></label>
                        <textarea name="motivo_servicio" class="form-control" rows="2" required placeholder="Ej. Cambio de aceite, pastillas de freno y ajuste de cadena"></textarea>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold">Notas</label>
                        <input type="text" name="notas" class="form-control" placeholder="Observaciones extras">
                    </div>

                    <input type="hidden" name="cliente_id" id="citaClienteIdHidden" value="">
                    <input type="hidden" name="vehiculo_id" id="citaVehiculoIdHidden" value="">
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary-custom btn-sm">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Guardar Cita
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Detalle de Cita -->
<div class="modal fade" id="modalDetalleCita" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white border-0">
                <h5 class="modal-title fw-bold" id="detalleCitaTitulo">
                    <i class="fa-solid fa-motorcycle text-danger me-2"></i> Detalle de Cita
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4" id="detalleCitaCuerpo">
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                <a href="#" id="btnCrearOrdenDesdeCita" class="btn btn-primary-custom btn-sm">
                    <i class="fa-solid fa-wrench me-1"></i> Ingresar al Taller (Nueva Orden)
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const calendarEl = document.getElementById('calendar');
    
    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        locale: 'es',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek'
        },
        buttonText: {
            today: 'Hoy',
            month: 'Mes',
            week: 'Semana',
            day: 'Día',
            list: 'Lista'
        },
        events: '<?= url("api/eventos_agenda.php") ?>',
        editable: false,
        selectable: true,
        dayMaxEvents: true,
        height: 'auto',
        dateClick: function (info) {
            document.getElementById('citaFechaHora').value = info.dateStr + 'T09:00';
            const modal = new bootstrap.Modal(document.getElementById('modalNuevaCita'));
            modal.show();
        },
        eventClick: function (info) {
            info.jsEvent.preventDefault();
            const props = info.event.extendedProps;

            if (props.tipo === 'cita') {
                const cuerpo = document.getElementById('detalleCitaCuerpo');
                const btnOrden = document.getElementById('btnCrearOrdenDesdeCita');

                cuerpo.innerHTML = `
                    <div class="mb-3">
                        <span class="badge bg-danger mb-2">CITA PROGRAMADA</span>
                        <h4 class="fw-bold mb-1">${props.cliente}</h4>
                        <div class="text-secondary small"><i class="fa-solid fa-phone me-1"></i> ${props.telefono || 'Sin teléfono'}</div>
                    </div>
                    <div class="bg-light p-3 rounded mb-3 border">
                        <div class="fw-bold text-dark"><i class="fa-solid fa-motorcycle text-danger me-1"></i> ${props.moto || 'Moto'}</div>
                        <div class="text-muted small">Placa: <strong>${props.placa || 'N/A'}</strong></div>
                        <hr class="my-2">
                        <div class="small"><strong>Fecha y Hora:</strong> ${new Date(info.event.start).toLocaleString()}</div>
                    </div>
                    <div class="mb-2">
                        <label class="text-secondary small fw-bold">TRABAJO SOLICITADO:</label>
                        <p class="mb-0 text-dark fw-semibold">${props.motivo}</p>
                    </div>
                `;

                btnOrden.href = `<?= url('modules/orden_nueva.php') ?>?nombre=${encodeURIComponent(props.cliente)}&telefono=${encodeURIComponent(props.telefono || '')}&moto=${encodeURIComponent(props.moto || '')}&placa=${encodeURIComponent(props.placa || '')}&falla=${encodeURIComponent(props.motivo || '')}`;
                
                const bsModal = new bootstrap.Modal(document.getElementById('modalDetalleCita'));
                bsModal.show();
            } else if (props.tipo === 'orden') {
                window.location.href = `<?= url('modules/orden_detalle.php?id=') ?>` + props.orden_id;
            }
        }
    });

    calendar.render();

    const clientSelect = document.getElementById('citaClienteSelect');
    clientSelect.addEventListener('change', function () {
        const selected = this.options[this.selectedIndex];
        if (this.value) {
            document.getElementById('citaNombreCliente').value = selected.dataset.nombre || '';
            document.getElementById('citaTelefono').value = selected.dataset.tel || '';
            document.getElementById('citaClienteIdHidden').value = this.value;

            fetch(`<?= url('api/buscar_vehiculo.php') ?>?cliente_id=${this.value}`)
                .then(r => r.json())
                .then(motos => {
                    if (motos.length > 0) {
                        const m = motos[0];
                        document.getElementById('citaMoto').value = `${m.marca} ${m.modelo}`;
                        document.getElementById('citaPlaca').value = m.placa;
                        document.getElementById('citaVehiculoIdHidden').value = m.id;
                    }
                });
        } else {
            document.getElementById('citaClienteIdHidden').value = '';
            document.getElementById('citaVehiculoIdHidden').value = '';
        }
    });

    document.getElementById('formCita').addEventListener('submit', function (e) {
        e.preventDefault();
        const formData = new FormData(this);

        fetch('<?= url("api/guardar_cita.php") ?>', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                const modal = bootstrap.Modal.getInstance(document.getElementById('modalNuevaCita'));
                modal.hide();
                this.reset();
                calendar.refetchEvents();
                Swal.fire({
                    icon: 'success',
                    title: '¡Cita Guardada!',
                    confirmButtonColor: '#B10218'
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: res.error || 'No se pudo guardar la cita.',
                    confirmButtonColor: '#B10218'
                });
            }
        });
    });
});
</script>
