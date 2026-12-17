document.querySelectorAll('[data-progress-plan]').forEach((form) => {
    const list = form.querySelector('[data-plan-milestones]');
    const template = form.querySelector('[data-plan-template]');
    const add = form.querySelector('[data-add-milestone]');

    function numberRows() {
        const rows = list.querySelectorAll('[data-plan-row]');
        rows.forEach((row, index) => {
            row.querySelector('[data-plan-label]').textContent = `Mốc ${index + 1}`;
            row.querySelectorAll('input[name]').forEach((field) => {
                field.name = field.name.replace(/milestones\[[^\]]+\]/, `milestones[${index}]`);
            });
            row.querySelector('[data-remove-milestone]').disabled = rows.length <= 1;
        });
        add.disabled = rows.length >= 30;
    }

    add.addEventListener('click', () => {
        if (list.children.length >= 30) return;
        list.append(template.content.cloneNode(true));
        numberRows();
        list.lastElementChild.querySelector('input').focus();
    });

    list.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-remove-milestone]');
        if (!remove || list.children.length <= 1) return;
        const row = remove.closest('[data-plan-row]');
        const next = row.nextElementSibling || row.previousElementSibling;
        row.remove();
        numberRows();
        (next?.querySelector('input') || add).focus();
    });

    numberRows();
});
