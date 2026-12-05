const form = document.querySelector('[data-review-attachment-upload]');

if (form) {
    const rows = form.querySelector('[data-attachment-rows]');
    const addButton = form.querySelector('[data-add-attachment-row]');
    const submitButton = form.querySelector('[data-submit-attachments]');
    const feedback = form.querySelector('[data-upload-feedback]');
    const getRows = () => [...rows.querySelectorAll('[data-attachment-row]')];
    addButton.disabled = false;
    submitButton.disabled = false;

    const showFeedback = (message, state = 'success') => {
        feedback.textContent = message;
        const colors = { error: 'text-red-700', progress: 'text-slate-600', success: 'text-emerald-800' };
        feedback.className = 'text-sm ' + colors[state];
        feedback.setAttribute('role', state === 'error' ? 'alert' : 'status');
    };

    const clearErrors = () => {
        feedback.textContent = '';
        feedback.className = 'hidden text-sm';
        rows.querySelectorAll('[data-attachment-error]').forEach((element) => {
            element.textContent = '';
            element.classList.add('hidden');
        });
    };

    addButton.addEventListener('click', () => {
        const currentRows = getRows();
        const index = currentRows.length;
        if (index >= 10) return;
        const row = currentRows[0].cloneNode(true);
        row.querySelectorAll('[name]').forEach((input) => {
            input.name = input.name.replace(/attachments\[\d+\]/, 'attachments[' + index + ']');
            if (input.type === 'file') input.value = '';
        });
        row.querySelector('[data-attachment-error]').textContent = '';
        row.querySelector('[data-attachment-error]').classList.add('hidden');
        rows.appendChild(row);
        addButton.disabled = index + 1 >= 10;
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (submitButton.disabled) return;
        clearErrors();
        const body = new FormData(form);
        rows.disabled = true;
        addButton.disabled = true;
        submitButton.disabled = true;
        showFeedback('Đang tải tệp chứng cứ…', 'progress');
        let uploaded = false;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body,
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (response.redirected || response.status === 401) {
                showFeedback('Phiên đăng nhập có thể đã hết hạn. Hãy tải lại trang hoặc đăng nhập lại trước khi thử tiếp.', 'error');
                return;
            }
            if (response.status === 403) {
                showFeedback('Bạn không có quyền tải chứng cứ cho kết quả này.', 'error');
                return;
            }
            if (response.status === 419) {
                showFeedback('Phiên làm việc đã hết hạn. Hãy tải lại trang hoặc đăng nhập lại trước khi thử tiếp.', 'error');
                return;
            }
            if (response.status === 413) {
                showFeedback('Tổng dung lượng vượt giới hạn của máy chủ. Hãy chia tệp thành nhiều lượt tải nhỏ hơn.', 'error');
                return;
            }
            if (!response.ok && response.status !== 422) {
                showFeedback('Hệ thống chưa thể lưu chứng cứ. Vui lòng thử lại sau.', 'error');
                return;
            }
            if (response.ok && (response.status !== 201
                || !response.headers.get('content-type')?.includes('application/json'))) {
                showFeedback('Không thể xác nhận kết quả tải lên. Hãy kiểm tra danh sách chứng cứ trước khi thử tiếp.', 'error');
                return;
            }

            const data = response.status === 422 ? await response.json().catch(() => null) : null;

            if (response.status === 422) {
                feedback.className = 'hidden text-sm';
                feedback.textContent = '';
                if (!data?.errors || typeof data.errors !== 'object') {
                    showFeedback('Tệp chưa hợp lệ. Vui lòng kiểm tra và thử lại.', 'error');
                    return;
                }
                const currentRows = getRows();
                for (const [field, messages] of Object.entries(data.errors)) {
                    const safeMessages = Array.isArray(messages) ? messages.filter((message) => typeof message === 'string') : [];
                    const match = /^attachments\.(\d+)\./.exec(field);
                    const row = match ? currentRows[Number(match[1])] : null;
                    if (row) {
                        const error = row.querySelector('[data-attachment-error]');
                        error.textContent = [error.textContent, ...safeMessages].filter(Boolean).join(' ');
                        error.classList.remove('hidden');
                    } else {
                        showFeedback(safeMessages.join(' ') || 'Tệp chưa hợp lệ. Vui lòng kiểm tra lại.', 'error');
                    }
                }
                return;
            }
            uploaded = true;
            showFeedback('Đã lưu tệp chứng cứ nội bộ.');
            form.reset();
            getRows().slice(1).forEach((row) => row.remove());

            const page = await fetch(window.location.href, {
                headers: { Accept: 'text/html' },
                credentials: 'same-origin',
            });
            if (!page.ok || page.redirected) throw new Error('Không thể cập nhật danh sách chứng cứ.');
            const updated = new DOMParser().parseFromString(await page.text(), 'text/html');
            const selector = '[data-result-attachments-for="' + form.dataset.resultId + '"]';
            const replacements = updated.querySelectorAll(selector);
            if (replacements.length === 0) throw new Error('Không tìm thấy danh sách chứng cứ.');
            document.querySelectorAll(selector).forEach((current, index) => {
                if (replacements[index]) current.replaceWith(replacements[index]);
            });
        } catch (error) {
            showFeedback(uploaded
                ? 'Đã lưu tệp nhưng chưa cập nhật được danh sách. Nội dung kết luận đang soạn vẫn được giữ.'
                : 'Không thể tải tệp. Nội dung kết luận đang soạn vẫn được giữ. Hãy kiểm tra danh sách chứng cứ trước khi thử lại.', 'error');
        } finally {
            rows.disabled = false;
            addButton.disabled = getRows().length >= 10;
            submitButton.disabled = false;
        }
    });
}
