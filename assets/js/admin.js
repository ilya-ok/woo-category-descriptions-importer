jQuery(function($) {
    const dropzone = $('#wcdi-dropzone');
    const progress = $('#wcdi-progress');
    const bar = $('#wcdi-bar');
    const status = $('#wcdi-status');
    const log = $('#wcdi-log');

    dropzone.on('dragover', e => e.preventDefault())
            .on('drop', e => {
                e.preventDefault();
                const file = e.originalEvent.dataTransfer.files[0];
                if (file && file.name.endsWith('.csv')) upload(file);
            })
            .on('click', () => $('<input type="file" accept=".csv">').on('change', e => upload(e.target.files[0])).click());

    function upload(file) {
        const fd = new FormData();
        fd.append('file', file);
        fd.append('action', 'wcdi_upload_csv');
        fd.append('nonce', wcdi.nonce);

        $.ajax({ url: wcdi.ajax, method: 'POST', data: fd, processData: false, contentType: false,
            success: r => r.success ? startImport(r.data.path) : alert(r.data.message)
        });
    }

    function startImport(path) {
        progress.show();
        status.text('Импорт запущен...');
        bar.val(0);
        log.empty();

        $.post(wcdi.ajax, {
            action: 'wcdi_start_import',
            nonce: wcdi.nonce,
            path: path
        }, function(r) {
            if (r.success) {
                bar.val(100);
                status.html('Готово! Обновлено <strong>' + r.data.updated + '</strong> из ' + r.data.total);
                log.empty();
                r.data.log.forEach(line => {
                    log.append('<div style="margin:4px 0;padding:6px 10px;background:#f9f9f9;border-left:4px solid #2271b1;">' + line + '</div>');
                });
            } else {
                alert('Ошибка: ' + (r.data.message || 'Неизвестная ошибка'));
            }
        });
    }
});