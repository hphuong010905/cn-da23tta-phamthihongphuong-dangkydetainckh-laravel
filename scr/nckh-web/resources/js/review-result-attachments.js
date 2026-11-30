const form = document.querySelector('[data-review-attachment-upload]');

if (form) {
    const rows = form.querySelector('[data-attachment-rows]');
    const addButton = form.querySelector('[data-add-attachment-row]');
    const submitButton = form.querySelector('[data-submit-attachments]');
    const feedback = form.querySelector('[data-upload-feedback]');
    addButton.disabled = false;
    submitButton.disabled = false;

    const showFeedback = (message, error = false) => {
        feedback.textContent = message;
        feedback.className = error ? 'text-sm text-red-700' : 'text-sm text-emerald-800';
        feedback.setAttribute('role', error ? 'alert' : 'status');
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
        const index = rows.children.length;
        if (index >= 10) return;
        const row = rows.firstElementChild.cloneNode(true);
        row.querySelectorAll('[name]').forEach((input) => {
            input.name = input.name.replace(/attachments\[\d+\]/, 'attachments[' + index + ']');
            if (input.type === 'file') input.value = '';
        });
        row.querySelector('[data-attachment-error]').textContent = '';
        row.querySelector('[data-attachment-error]').classList.add('hidden');
        rows.appendChild(row);
        addButton.disabled = rows.children.length >= 10;
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearErrors();
        submitButton.disabled = true;
        let uploaded = false;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (response.redirected) {
                showFeedback('Phiên đăng nhập có thể đã hết hạn. Hãy tải lại trang hoặc đăng nhập lại trước khi thử tiếp.', true);
                return;
            }
            if (response.status === 403) {
                showFeedback('Bạn không có quyền tải chứng cứ cho kết quả này.', true);
                return;
            }
            if (response.status === 419) {
                showFeedback('Phiên làm việc đã hết hạn. Hãy tải lại trang hoặc đăng nhập lại trước khi thử tiếp.', true);
                return;
            }
            if (!response.ok && response.status !== 422) {
                showFeedback('Hệ thống chưa thể lưu chứng cứ. Vui lòng thử lại sau.', true);
                return;
            }
            if (response.ok && (response.status !== 201
                || !response.headers.get('content-type')?.includes('application/json'))) {
                showFeedback('Không thể xác nhận kết quả tải lên. Hãy kiểm tra danh sách chứng cứ trước khi thử tiếp.', true);
                return;
            }

            const data = response.status === 422 ? await response.json().catch(() => null) : null;

            if (response.status === 422) {
                if (!data?.errors || typeof data.errors !== 'object') {
                    showFeedback('Tệp chưa hợp lệ. Vui lòng kiểm tra và thử lại.', true);
                    return;
                }
                for (const [field, messages] of Object.entries(data.errors)) {
                    const safeMessages = Array.isArray(messages) ? messages.filter((message) => typeof message === 'string') : [];
                    const match = /^attachments\.(\d+)\./.exec(field);
                    const row = match ? rows.children[Number(match[1])] : null;
                    if (row) {
                        const error = row.querySelector('[data-attachment-error]');
                        error.textContent = [error.textContent, ...safeMessages].filter(Boolean).join(' ');
                        error.classList.remove('hidden');
                    } else {
                        showFeedback(safeMessages.join(' ') || 'Tệp chưa hợp lệ. Vui lòng kiểm tra lại.', true);
                    }
                }
                return;
            }
            uploaded = true;
            showFeedback('Đã lưu tệp chứng cứ nội bộ.');
            form.reset();
            while (rows.children.length > 1) rows.lastElementChild.remove();
            addButton.disabled = false;

            const page = await fetch(window.location.href, {
                headers: { Accept: 'text/html' },
                credentials: 'same-origin',
            });
            if (!page.ok) throw new Error('Không thể cập nhật danh sách chứng cứ.');
            const updated = new DOMParser().parseFromString(await page.text(), 'text/html');
            const selector = '[data-result-attachments-for="' + form.dataset.resultId + '"]';
            const replacements = updated.querySelectorAll(selector);
            document.querySelectorAll(selector).forEach((current, index) => {
                if (replacements[index]) current.replaceWith(replacements[index]);
            });
        } catch (error) {
            showFeedback(uploaded
                ? 'Đã lưu tệp nhưng chưa cập nhật được danh sách. Nội dung kết luận đang soạn vẫn được giữ.'
                : 'Không thể tải tệp. Nội dung kết luận đang soạn vẫn được giữ; vui lòng thử lại.', true);
        } finally {
            submitButton.disabled = false;
        }
    });
}
