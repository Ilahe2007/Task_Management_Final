        </main>

        <footer class="footer">
            <p>Task Manager, made with PHP and MySQL by Ilaha Algayeva</p>
        </footer>
    </div>
</div>

<script src="js/vendor/jquery.min.js"></script>
<?php if (!empty($useJqueryUi)): ?>
    <script src="js/vendor/jquery-ui.min.js"></script>
<?php endif; ?>
<script src="js/app.js"></script>
<?php if (!empty($extraScripts)) echo $extraScripts; ?>
</body>
</html>
