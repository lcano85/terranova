<?php
require __DIR__ . '/../layouts/header.php';
Auth::requireRole('admin');
require_once __DIR__ . '/../../core/Csrf.php';
require_once __DIR__ . '/../../core/Pagination.php';
$money=static fn($v):string=>$v===null?'—':'S/ '.number_format((float)$v,2);
$pagination=Pagination::paginateArray($products,'delivery_page','delivery_per_page',[10,20,50,100]);
$visibleProducts=$pagination['rows'];
?>
<div class="app-shell d-flex">
<?php require __DIR__ . '/../layouts/sidebar_admin.php';?>
<div class="content p-4">
  <div class="page-toolbar mb-3"><div><h3 class="mb-0">Precios delivery</h3><div class="text-muted small">El precio de carta es la venta por porción guardada en el costeo de cada receta.</div></div></div>
  <?php if(!empty($msg)):?><div class="alert alert-<?=Helpers::e($msg['type'])?>"><?=Helpers::e($msg['text'])?></div><?php endif;?>

  <div class="card shadow-sm mb-3 border-primary"><div class="card-body">
    <form method="POST" class="row g-3 align-items-end" id="commissionForm">
      <input type="hidden" name="_csrf" value="<?=Helpers::e(Csrf::token())?>"><input type="hidden" name="action" value="update_commissions">
      <div class="col-lg-3"><h5 class="mb-1">Comisiones</h5><div class="text-muted small">Modifica los porcentajes para recalcular los precios sugeridos.</div></div>
      <?php foreach($platforms as $platform):?><div class="col-6 col-lg-2"><label class="form-label"><?=Helpers::e($platform['name'])?></label><div class="input-group"><input class="form-control" type="number" min="0" max="99.99" step=".01" name="commissions[<?=(int)$platform['id']?>]" value="<?=Helpers::e((string)$platform['commission_percent'])?>" data-commission-platform="<?=(int)$platform['id']?>" required><span class="input-group-text">%</span></div></div><?php endforeach;?>
      <div class="col-lg-3 d-grid"><button class="btn btn-primary">Guardar comisiones</button></div>
    </form>
    <div class="form-text mt-2">El precio sugerido busca que recibas el precio de carta después de descontar la comisión.</div>
  </div></div>

  <div class="card shadow-sm mb-3"><div class="card-body"><form method="GET" class="row g-2 align-items-end">
    <div class="col-md-4"><label class="form-label">Área</label><select class="form-select" name="area"><option value="">Todas</option><option value="cocina" <?=$area==='cocina'?'selected':''?>>Cocina</option><option value="barra" <?=$area==='barra'?'selected':''?>>Barra</option></select></div>
    <div class="col-md-5"><label class="form-label">Producto</label><input class="form-control" name="q" value="<?=Helpers::e($search)?>" placeholder="Buscar producto"></div>
    <div class="col-md-3 d-flex gap-2"><button class="btn btn-outline-primary flex-grow-1">Filtrar</button><a class="btn btn-outline-secondary" href="<?=Helpers::e(BASE_URL.'/admin/delivery-pricing')?>">Limpiar</a></div>
  </form></div></div>

  <div class="card shadow-sm"><div class="card-body table-responsive">
    <p class="small text-muted">El precio azul es el sugerido. Si falta el precio de carta o el costo, completa el costeo en <a href="/admin/recipes">Recetario</a>. Guarda por fila solo si cambias precios manuales.</p>
    <table class="table align-middle" style="min-width:990px"><thead><tr><th>Producto</th><th class="text-end">Costo por porción</th><th class="text-end">Precio de carta</th><?php foreach($platforms as $platform):?><th style="min-width:190px"><?=Helpers::e($platform['name'])?></th><?php endforeach;?><th></th></tr></thead><tbody>
    <?php foreach($visibleProducts as $product):$formId='deliveryProduct'.(int)$product['id'];?>
      <tr data-delivery-product data-card-price="<?=Helpers::e((string)($product['unit_price']??''))?>">
        <td><div class="fw-semibold"><?=Helpers::e($product['name'])?></div><div class="text-muted small"><?=Helpers::e($product['area'])?></div></td>
        <td class="text-end"><?=$product['cost']===null?'Pendiente':$money($product['cost'])?></td>
        <td class="text-end fw-semibold"><?=$product['unit_price']===null?'Sin precio':$money($product['unit_price'])?></td>
        <?php foreach($product['platforms'] as $platform):?><td data-platform-cell="<?=(int)$platform['id']?>">
          <strong class="text-primary" data-suggested><?=$money($platform['suggested_price'])?></strong>
          <details class="small mt-1" <?=$platform['published_price']!==null?'open':''?>>
            <summary>Precio manual</summary>
            <input class="form-control form-control-sm my-1" type="number" min="0" max="9999999999.99" step=".01"
              name="prices[<?=(int)$platform['id']?>]" value="<?=Helpers::e((string)$platform['published_price'])?>"
              form="<?=$formId?>" data-published placeholder="Usar sugerido" aria-label="Precio manual <?=Helpers::e($platform['name'])?>">
            <button class="btn btn-sm btn-link p-0" type="button" data-use-suggested>Usar sugerido</button>
          </details>
          <div class="small text-muted">Comisión <span data-fee></span><br>Neto <strong data-net></strong></div>
        </td><?php endforeach;?>
        <td><form method="POST" id="<?=$formId?>"><input type="hidden" name="_csrf" value="<?=Helpers::e(Csrf::token())?>"><input type="hidden" name="action" value="save_product_prices"><input type="hidden" name="recipe_id" value="<?=(int)$product['id']?>"><button class="btn btn-sm btn-primary">Guardar</button></form></td>
      </tr>
    <?php endforeach;?>
    <?php if(empty($visibleProducts)):?><tr><td colspan="<?=4+count($platforms)?>" class="text-muted text-center py-4">No hay productos con los filtros seleccionados.</td></tr><?php endif;?>
    </tbody></table><?=Pagination::render($pagination['meta'])?>
  </div></div>
</div></div>
<script>
document.addEventListener('DOMContentLoaded',()=>{
 const money=v=>'S/ '+Number(v||0).toLocaleString('es-PE',{minimumFractionDigits:2,maximumFractionDigits:2});
 const recalc = row => row.querySelectorAll('[data-platform-cell]').forEach(cell => {
   const field = document.querySelector('[data-commission-platform="'+cell.dataset.platformCell+'"]');
   const rate = field.validity.valid ? field.valueAsNumber / 100 : null;
   const sale = Number(row.dataset.cardPrice);
   const suggested = sale > 0 && rate !== null ? Math.round(sale * 100 / (1-rate)) / 100 : null;
   const manual = cell.querySelector('[data-published]');
   const price = manual.value === '' ? suggested : manual.valueAsNumber;
   const valid = price !== null && rate !== null && manual.validity.valid;
   cell.querySelector('[data-suggested]').textContent = suggested === null ? '—' : money(suggested);
   cell.querySelector('[data-fee]').textContent = valid ? money(price * rate) : '—';
   cell.querySelector('[data-net]').textContent = valid ? money(price * (1-rate)) : '—';
 });
 document.querySelectorAll('[data-delivery-product]').forEach(row => {
   recalc(row);
   row.addEventListener('input', () => recalc(row));
   row.querySelectorAll('[data-use-suggested]').forEach(button => button.addEventListener('click', () => {
     button.closest('details').querySelector('input').value = '';
     recalc(row);
   }));
 });
 document.querySelectorAll('[data-commission-platform]').forEach(input=>input.addEventListener('input',()=>document.querySelectorAll('[data-delivery-product]').forEach(recalc)));
});
</script>
<?php require __DIR__ . '/../layouts/footer.php';?>
