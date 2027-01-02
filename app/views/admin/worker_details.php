<div class="modal fade" id="workerDetails" tabindex="-1" aria-labelledby="detailsTitle" data-bs-backdrop="static">
  <div class="modal-dialog modal-dialog-scrollable">
    <form class="modal-content" method="post" autocomplete="off">
      <input type="hidden" name="_csrf" value="<?= Helpers::e(Csrf::token()) ?>">
      <div class="modal-header">
        <h5 class="modal-title" id="detailsTitle">Datos · <span></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <div role="status" hidden></div>
        <fieldset disabled>
          <div id="accountRows"></div>
          <button type="button" class="btn btn-outline-primary btn-sm" data-add>+ Banco</button>
          <template id="accountTemplate">
            <div class="border rounded p-3 mb-2">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <strong></strong>
                <button type="button" class="btn btn-sm btn-outline-danger">Quitar</button>
              </div>
              <label class="d-block">Banco<select class="form-select mt-1"></select></label>
              <div hidden>
                <label class="d-block mt-2">Nombre del nuevo banco
                  <input class="form-control mt-1" maxlength="80">
                </label>
              </div>
              <label class="d-block mt-2">Número de cuenta
                <input class="form-control mt-1" inputmode="numeric" maxlength="40" placeholder="Ej. 001-23456789">
              </label>
            </div>
          </template>
          <hr>
          <div class="row g-3">
            <?php foreach (['whatsapp'=>'WhatsApp', 'family_phone'=>'Contacto familiar', 'yape'=>'N.º de Yape', 'plin'=>'N.º de Plin'] as $field=>$label): ?>
              <label class="col-sm-6"><?= $label ?>
                <input class="form-control mt-1" type="tel" name="<?= $field ?>" maxlength="24">
              </label>
            <?php endforeach; ?>
          </div>
        </fieldset>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
        <button class="btn btn-primary" type="submit" disabled>Guardar datos</button>
      </div>
    </form>
  </div>
</div>
<script>
(() => {
  const modal = document.getElementById('workerDetails');
  const form = modal.querySelector('form');
  const fields = form.querySelector('fieldset');
  const save = form.querySelector('[type=submit]');
  const status = form.querySelector('[role=status]');
  const rows = form.querySelector('#accountRows');
  let banks = [];
  let url, session;
  function message(text, type = 'info') {
    status.hidden = !text;
    status.className = 'alert alert-' + type;
    status.textContent = text;
  }
  function refreshRows() {
    [...rows.children].forEach((row, i) => {
      row.querySelector('strong').textContent = 'Cuenta ' + (i + 1);
      const select = row.querySelector('select');
      const [custom, number] = row.querySelectorAll('input');
      const isNew = select.value === '*';
      custom.parentElement.parentElement.hidden = !isNew;
      custom.disabled = !isNew;
      custom.required = isNew;
      select.required = rows.children.length > 1 || !!number.value;
      number.required = rows.children.length > 1 || !!select.value;
      number.name = 'accounts[' + i + '][account_number]';
      select.removeAttribute('name');
      (isNew ? custom : select).name = 'accounts[' + i + '][bank]';
    });
  }
  function appendRow(item = {}) {
    const row = form.querySelector('template').content.firstElementChild.cloneNode(true);
    const select = row.querySelector('select');
    select.add(new Option('Seleccionar banco', ''));
    banks.forEach(name => select.add(new Option(name, name)));
    select.add(new Option('Otro banco…', '*'));
    select.value = item.bank || '';
    row.querySelector('[inputmode]').value = item.account_number || '';
    row.querySelector('button').onclick = () => {
      row.remove();
      if (!rows.children.length) appendRow();
      refreshRows();
      message('');
    };
    rows.append(row);
    refreshRows();
    return select;
  }
  rows.oninput = rows.onchange = refreshRows;
  form.querySelector('[data-add]').onclick = () => {
    const select = rows.querySelector('select');
    if (rows.children.length === 1 && !select.value && !rows.querySelector('[inputmode]').value) {
      select.value = '*';
      refreshRows();
      rows.querySelector('input').focus();
    } else {
      appendRow().focus();
    }
    message('');
  };
  async function request(options) {
    const response = await fetch(url, {...options, headers: {Accept: 'application/json'}});
    if (!response.headers.get('content-type')?.includes('application/json')) throw Error('Recarga la página e inicia sesión.');
    const result = await response.json();
    if (!response.ok) throw Error(result.message || 'No se pudo completar la operación.');
    return result;
  }
  modal.addEventListener('hide.bs.modal', () => {
    session = null;
    form.reset();
    rows.replaceChildren();
  });
  modal.addEventListener('show.bs.modal', async event => {
    const current = session = Symbol();
    const trigger = event.relatedTarget;
    url = new URL(location.href);
    url.searchParams.set('worker_details', trigger.dataset.id);
    modal.querySelector('h5 span').textContent = trigger.dataset.name;
    fields.disabled = save.disabled = true;

    message('Cargando datos…');
    try {
      const {data, banks: options, accounts} = await request({});
      if (session !== current) return;
      banks = options;
      rows.replaceChildren();
      if (accounts.length) accounts.forEach(appendRow);
      else appendRow();
      for (const [key, value] of Object.entries(data)) form.elements[key].value = value ?? '';
      fields.disabled = save.disabled = false;
      message('');
    } catch (error) {
      if (session === current) message(error.message, 'danger');
    }
  });
  form.onsubmit = async event => {
    event.preventDefault();
    if (save.disabled) return;
    const current = session;
    const body = new FormData(form);
    fields.disabled = save.disabled = true;
    message('Guardando…');
    try {
      await request({method: 'POST', body});
      if (session !== current) return;
      message('Datos guardados.', 'success');
    } catch (error) {
      if (session === current) message(error.message, 'danger');
    } finally {
      if (session === current) fields.disabled = save.disabled = false;
    }
  };
  fields.addEventListener('input', () => message(''));
})();
</script>
