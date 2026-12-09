      </main>
      <!-- Footer-->
      <footer class="footer">
        <div class="container-fluid">
          <div class="row text-muted">
            <div class="col-6 text-start">
              <p class="mb-0">
                <a class="text-muted" href="<?= APP_URL ?>">
                  &copy;&nbsp;
                  <strong><?= APP_NAME ?>&nbsp;</strong>
                </a>
                All Right Reserved.
              </p>
            </div>
            <div class="col-6 text-end">
              <p class="mb-0">
                Designed By&nbsp;
                <a class="text-muted" href="http://github.com/pirulug" target="_blank">Pirulug</a>
                <span class="badge bg-body-secondary text-body-secondary fw-normal ms-2">v<?= APP_VERSION ?></span>
              </p>
            </div>
          </div>
        </div>
      </footer>
    </div>
    <?php render_partial("xontrol/back-to-top"); ?>
  </div>
  <?php render_partial("xontrol/scripts"); ?>
</body>

</html>
