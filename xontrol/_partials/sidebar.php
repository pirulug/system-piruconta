<nav class="sidebar js-sidebar" id="sidebar">
  <div class="sidebar-content js-simplebar">
    <a class="sidebar-brand" href="<?= XONTROL_URL ?>/dashboard.php">
      <span class="sidebar-brand-text align-middle"><?= APP_NAME ?></span>
    </a>
    <a class="sidebar-close js-sidebar-close" href="#"><i class="bi bi-x-lg"></i></a>
    <ul class="sidebar-nav">
      <li class="sidebar-item <?= Sidebar::active("dashboard.php") ?>">
        <a class="sidebar-link" href="<?= XONTROL_URL ?>/dashboard.php">
          <i class="align-middle bi bi-sliders"></i>
          <span class="align-middle">Dashboard</span>
        </a>
      </li>

      <li class="sidebar-item <?= Sidebar::active("taxes") ?>">
        <a class="sidebar-link" href="<?= XONTROL_URL ?>/taxes/index.php">
          <i class="align-middle bi bi-calculator"></i>
          <span class="align-middle">Liquidación Impuestos</span>
        </a>
      </li>

      <li class="sidebar-item <?= Sidebar::active("sales") ?>">
        <a class="sidebar-link <?= Sidebar::collapsed("sales") ?>" data-bs-toggle="collapse" data-bs-target="#group_sales">
          <i class="align-middle bi bi-receipt-cutoff me-2"></i>
          <span class="align-middle">Ventas</span>
        </a>
        <ul id="group_sales" class="sidebar-dropdown list-unstyled collapse <?= Sidebar::show("sales") ?>" data-bs-parent="#sidebar">
          <li class="sidebar-item <?= Sidebar::active("sales/new") ?>">
            <a class="sidebar-link" href="<?= XONTROL_URL ?>/sales/new.php">
              <span class="align-middle">Nueva Venta</span>
            </a>
          </li>
          <li class="sidebar-item <?= Sidebar::active(["sales/index", "sales"], ["sales/new"]) ?>">
            <a class="sidebar-link" href="<?= XONTROL_URL ?>/sales/index.php">
              <span class="align-middle">Registro de Ventas</span>
            </a>
          </li>
        </ul>
      </li>

      <li class="sidebar-item <?= Sidebar::active("purchases") ?>">
        <a class="sidebar-link <?= Sidebar::collapsed("purchases") ?>" data-bs-toggle="collapse" data-bs-target="#group_purchases">
          <i class="align-middle bi bi-bag-check me-2"></i>
          <span class="align-middle">Compras</span>
        </a>
        <ul id="group_purchases" class="sidebar-dropdown list-unstyled collapse <?= Sidebar::show("purchases") ?>" data-bs-parent="#sidebar">
          <li class="sidebar-item <?= Sidebar::active("purchases/new") ?>">
            <a class="sidebar-link" href="<?= XONTROL_URL ?>/purchases/new.php">
              <span class="align-middle">Nueva Compra</span>
            </a>
          </li>
          <li class="sidebar-item <?= Sidebar::active(["purchases/index", "purchases"], ["purchases/new"]) ?>">
            <a class="sidebar-link" href="<?= XONTROL_URL ?>/purchases/index.php">
              <span class="align-middle">Registro de Compras</span>
            </a>
          </li>
        </ul>
      </li>

      <li class="sidebar-item <?= Sidebar::active("partners") ?>">
        <a class="sidebar-link <?= Sidebar::collapsed("partners") ?>" data-bs-toggle="collapse" data-bs-target="#group_partners">
          <i class="align-middle bi bi-building me-2"></i>
          <span class="align-middle">Clientes y Proveedores</span>
        </a>
        <ul id="group_partners" class="sidebar-dropdown list-unstyled collapse <?= Sidebar::show("partners") ?>" data-bs-parent="#sidebar">
          <li class="sidebar-item <?= Sidebar::active("partners/new") ?>">
            <a class="sidebar-link" href="<?= XONTROL_URL ?>/partners/new.php">
              <span class="align-middle">Nuevo Tercero</span>
            </a>
          </li>
          <li class="sidebar-item <?= Sidebar::active(["partners/index", "partners"], ["partners/new"]) ?>">
            <a class="sidebar-link" href="<?= XONTROL_URL ?>/partners/index.php">
              <span class="align-middle">Lista de Terceros</span>
            </a>
          </li>
        </ul>
      </li>

      <?php if (is_role(["Administrador"])): ?>
        <li class="sidebar-item <?= Sidebar::active("users") ?>">
          <a class="sidebar-link <?= Sidebar::collapsed("users") ?>" data-bs-toggle="collapse" data-bs-target="#group_users">
            <i class="align-middle bi bi-people me-2"></i>
            <span class="align-middle">Usuarios</span>
          </a>
          <ul id="group_users" class="sidebar-dropdown list-unstyled collapse <?= Sidebar::show("users") ?>" data-bs-parent="#sidebar">
            <li class="sidebar-item <?= Sidebar::active("users/new") ?>">
              <a class="sidebar-link" href="<?= XONTROL_URL ?>/users/new.php">
                <span class="align-middle">Nuevo Usuario</span>
              </a>
            </li>
            <li class="sidebar-item <?= Sidebar::active(["users/index", "users"], ["users/new"]) ?>">
              <a class="sidebar-link" href="<?= XONTROL_URL ?>/users/index.php">
                <span class="align-middle">Lista de usuarios</span>
              </a>
            </li>
          </ul>
        </li>

        <?php if (is_role(["SuperAdministrador"])): ?>
          <li class="sidebar-item <?= Sidebar::active("settings") ?>">
            <a class="sidebar-link <?= Sidebar::collapsed("settings") ?>" data-bs-toggle="collapse" data-bs-target="#group_settings">
              <i class="align-middle bi bi-gear me-2"></i>
              <span class="align-middle">Configuración</span>
            </a>
            <ul id="group_settings" class="sidebar-dropdown list-unstyled collapse <?= Sidebar::show("settings") ?>" data-bs-parent="#sidebar">
              <li class="sidebar-item <?= Sidebar::active(["settings/index", "settings"], ["tax", "formats", "smtp", "mail-templates"]) ?>">
                <a class="sidebar-link" href="<?= XONTROL_URL ?>/settings/index.php">
                  <span class="align-middle">General</span>
                </a>
              </li>
              <li class="sidebar-item <?= Sidebar::active("settings/tax") ?>">
                <a class="sidebar-link" href="<?= XONTROL_URL ?>/settings/tax.php">
                  <span class="align-middle">Empresa y Régimen</span>
                </a>
              </li>
              <li class="sidebar-item <?= Sidebar::active("settings/formats") ?>">
                <a class="sidebar-link" href="<?= XONTROL_URL ?>/settings/formats.php">
                  <span class="align-middle">Formatos y Región</span>
                </a>
              </li>
              <li class="sidebar-item <?= Sidebar::active("settings/smtp") ?>">
                <a class="sidebar-link" href="<?= XONTROL_URL ?>/settings/smtp.php">
                  <span class="align-middle">SMTP</span>
                </a>
              </li>
              <li class="sidebar-item <?= Sidebar::active("settings/mail-templates") ?>">
                <a class="sidebar-link" href="<?= XONTROL_URL ?>/settings/mail-templates.php">
                  <span class="align-middle">Plantillas de Correo</span>
                </a>
              </li>
            </ul>
          </li>

          <li class="sidebar-item <?= Sidebar::active("system") ?>">
            <a class="sidebar-link <?= Sidebar::collapsed("system") ?>" data-bs-toggle="collapse" data-bs-target="#group_system">
              <i class="align-middle bi bi-hdd-stack me-2"></i>
              <span class="align-middle">Sistema</span>
            </a>
            <ul id="group_system" class="sidebar-dropdown list-unstyled collapse <?= Sidebar::show("system") ?>" data-bs-parent="#sidebar">
              <li class="sidebar-item <?= Sidebar::active("system/jobs") ?>">
                <a class="sidebar-link" href="<?= XONTROL_URL ?>/system/jobs.php">
                  <span class="align-middle">Monitor de Jobs</span>
                </a>
              </li>
              <li class="sidebar-item <?= Sidebar::active("system/logs") ?>">
                <a class="sidebar-link" href="<?= XONTROL_URL ?>/system/logs.php">
                  <span class="align-middle">Visor de Logs</span>
                </a>
              </li>
              <li class="sidebar-item <?= Sidebar::active("system/backup") ?>">
                <a class="sidebar-link" href="<?= XONTROL_URL ?>/system/backup.php">
                  <span class="align-middle">Respaldo SQL</span>
                </a>
              </li>
            </ul>
          </li>
        <?php endif; ?>

        <li class="sidebar-item <?= Sidebar::active("components") ?>">
          <a class="sidebar-link <?= Sidebar::collapsed("components") ?>" data-bs-toggle="collapse" data-bs-target="#group_components">
            <i class="align-middle bi bi-puzzle me-2"></i>
            <span class="align-middle">Componentes</span>
          </a>
          <ul id="group_components" class="sidebar-dropdown list-unstyled collapse <?= Sidebar::show("components") ?>" data-bs-parent="#sidebar">
            <li class="sidebar-item <?= Sidebar::active("components/barcode") ?>">
              <a class="sidebar-link" href="<?= XONTROL_URL ?>/components/barcode.php">
                <span class="align-middle">Código de Barras</span>
              </a>
            </li>
            <li class="sidebar-item <?= Sidebar::active("components/qrcode") ?>">
              <a class="sidebar-link" href="<?= XONTROL_URL ?>/components/qrcode.php">
                <span class="align-middle">Código QR</span>
              </a>
            </li>
            <li class="sidebar-item <?= Sidebar::active("components/pdf") ?>">
              <a class="sidebar-link" href="<?= XONTROL_URL ?>/components/pdf.php">
                <span class="align-middle">Generador PDF</span>
              </a>
            </li>
            <li class="sidebar-item <?= Sidebar::active("components/spreadsheet") ?>">
              <a class="sidebar-link" href="<?= XONTROL_URL ?>/components/spreadsheet.php">
                <span class="align-middle">Excel / CSV</span>
              </a>
            </li>
            <li class="sidebar-item <?= Sidebar::active("components/notifier") ?>">
              <a class="sidebar-link" href="<?= XONTROL_URL ?>/components/notifier.php">
                <span class="align-middle">Notificaciones</span>
              </a>
            </li>
            <li class="sidebar-item <?= Sidebar::active("components/security") ?>">
              <a class="sidebar-link" href="<?= XONTROL_URL ?>/components/security.php">
                <span class="align-middle">Seguridad / Cifrado</span>
              </a>
            </li>
            <li class="sidebar-item <?= Sidebar::active("components/uploader") ?>">
              <a class="sidebar-link" href="<?= XONTROL_URL ?>/components/uploader.php">
                <span class="align-middle">Carga de Medios</span>
              </a>
            </li>
            <li class="sidebar-item <?= Sidebar::active("components/wysi") ?>">
              <a class="sidebar-link" href="<?= XONTROL_URL ?>/components/wysi.php">
                <span class="align-middle">Editor WYSI</span>
              </a>
            </li>
            <li class="sidebar-item <?= Sidebar::active("components/validator") ?>">
              <a class="sidebar-link" href="<?= XONTROL_URL ?>/components/validator.php">
                <span class="align-middle">Validador</span>
              </a>
            </li>
          </ul>
        </li>
      <?php endif; ?>
    </ul>
  </div>
</nav>
<div class="sidebar-backdrop"></div>