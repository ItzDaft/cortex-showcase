<h1>Artículos extensos</h1>
<p class="text-muted mb-4">Consulta los envíos, su estado y las evaluaciones asignadas.</p>

<?php
$areasExtensos = array_values(array_unique(array_filter(array_column($extensos, 'nombre_area'))));
$estatusExtensos = array_values(array_unique(array_filter(array_column($extensos, 'estatus_extenso'))));
?>
<div class="card mb-4 admin-filters">
    <div class="card-body row g-3 align-items-end">
        <div class="col-lg-5"><label for="buscador-extensos" class="form-label">Buscar artículo</label><input type="text" id="buscador-extensos" class="form-control" placeholder="Título, autor o revisor..."></div>
        <div class="col-sm-6 col-lg-3"><label for="filtro-area-extensos" class="form-label">Área</label><select id="filtro-area-extensos" class="form-select"><option value="">Todas</option><?php foreach ($areasExtensos as $area): ?><option value="<?php echo htmlspecialchars($area); ?>"><?php echo htmlspecialchars($area); ?></option><?php endforeach; ?></select></div>
        <div class="col-sm-6 col-lg-4"><label for="filtro-estatus-extensos" class="form-label">Estatus</label><select id="filtro-estatus-extensos" class="form-select"><option value="">Todos</option><?php foreach ($estatusExtensos as $estatus): ?><option value="<?php echo htmlspecialchars($estatus); ?>"><?php echo htmlspecialchars($estatus); ?></option><?php endforeach; ?></select></div>
    </div>
</div>
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle tabla-extensos">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>ID Extenso</th>
                        <th>Título</th>
                        <th>Autor</th>
                        <th>Área</th>
                        <th>Estatus</th>
                        <th>Revisores Asignados</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($extensos)): ?>
                        <tr><td colspan="8" class="text-center">No se han enviado artículos extensos todavía.</td></tr>
                    <?php else: ?>
                        <?php foreach($extensos as $index => $extenso): ?>
                            <tr data-area="<?php echo htmlspecialchars($extenso['nombre_area']); ?>" data-estatus="<?php echo htmlspecialchars($extenso['estatus_extenso']); ?>">
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo $extenso['id']; ?></td>
                                <td><?php echo htmlspecialchars($extenso['titulo']); ?></td>
                                <td><?php echo htmlspecialchars($extenso['autor_nombre']); ?></td>
                                <td><?php echo htmlspecialchars($extenso['nombre_area']); ?></td>
                                <td>
                                    <span class="badge bg-info"><?php echo htmlspecialchars($extenso['estatus_extenso']); ?></span>
                                </td>
                                <td><?php echo htmlspecialchars($extenso['revisores_asignados'] ?? 'Pendiente'); ?></td>
                                <td class="table-actions">
                                    <div class="action-buttons">
                                    <button class="btn btn-sm btn-outline-primary btn-ver-evaluaciones" title="Ver evaluaciones" data-id="<?php echo $extenso['id']; ?>" data-bs-toggle="modal" data-bs-target="#evaluacionesModal"><i class="bi bi-clipboard2-check"></i><span>Evaluaciones</span></button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="evaluacionesModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Detalle de Evaluaciones del Extenso</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="evaluacionesBody">
        <div class="text-center"><div class="spinner-border"></div></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const baseUrl = '<?php echo BASE_URL; ?>';
    const evaluacionesModal = new bootstrap.Modal(document.getElementById('evaluacionesModal'));
    const evaluacionesBody = document.getElementById('evaluacionesBody');
    const buscador = document.getElementById('buscador-extensos');
    const filtroArea = document.getElementById('filtro-area-extensos');
    const filtroEstatus = document.getElementById('filtro-estatus-extensos');
    function filtrarExtensos() {
        const texto = buscador.value.trim().toLowerCase();
        document.querySelectorAll('.tabla-extensos tbody tr').forEach(row => {
            if (row.children.length === 1) return;
            const contenido = row.textContent.toLowerCase();
            const coincideTexto = !texto || contenido.includes(texto);
            const coincideArea = !filtroArea.value || row.dataset.area === filtroArea.value;
            const coincideEstatus = !filtroEstatus.value || row.dataset.estatus === filtroEstatus.value;
            row.style.display = coincideTexto && coincideArea && coincideEstatus ? '' : 'none';
        });
    }
    [buscador, filtroArea, filtroEstatus].forEach(control => control.addEventListener(control.tagName === 'SELECT' ? 'change' : 'input', filtrarExtensos));

    document.body.addEventListener('click', function(event) {
        const button = event.target.closest('.btn-ver-evaluaciones');
        if (button) {
            const extensoId = button.getAttribute('data-id');
            evaluacionesBody.innerHTML = '<div class="text-center"><div class="spinner-border"></div></div>';

            fetch(`${baseUrl}administrador/obtenerEvaluacionesExtenso/${extensoId}`)
                .then(res => res.json())
                .then(evaluaciones => {
                    evaluacionesBody.innerHTML = `<h5>Evaluaciones para el Extenso #${extensoId}</h5>`;

                    if (evaluaciones.length === 0) {
                        evaluacionesBody.innerHTML += '<p class="text-muted">Este extenso aún no tiene evaluaciones registradas.</p>';
                        return;
                    }

                    let html = '';
                    evaluaciones.forEach(eval => {
                        const veredictoClass = eval.veredicto === 'Favorable y Publicable' ? 'text-success' : (eval.veredicto === 'No Publicable' ? 'text-danger' : 'text-warning');
                        const pdfLink = eval.pdf_firmado_ruta 
                            ? `<a href="${baseUrl}archivo/ver/evaluaciones_firmadas/${eval.pdf_firmado_ruta}" target="_blank">Ver PDF Firmado</a>`
                            : '<span class="text-muted">Pendiente de firma</span>';

                        html += `
                            <div class="border-top pt-3 mt-3">
                                <h6>Evaluación de: ${eval.revisor_nombre}</h6>
                                <p class="mb-1"><strong>Veredicto:</strong> <span class="${veredictoClass}">${eval.veredicto}</span></p>
                                <p class="mb-1"><strong>Observaciones:</strong> ${eval.observaciones_generales || '<em>Sin observaciones.</em>'}</p>
                                <p class="mb-1"><strong>PDF Firmado:</strong> ${pdfLink}</p>
                            </div>
                        `;
                    });
                    evaluacionesBody.innerHTML += html;
                })
                .catch(error => {
                    console.error('Error:', error);
                    evaluacionesBody.innerHTML = '<p class="text-danger">Ocurrió un error al cargar las evaluaciones.</p>';
                });
        }
    });
});
</script>
