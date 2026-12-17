<div class="grid gap-3 sm:grid-cols-2">
    <x-projects.execution-input name="decision_number" label="Số văn bản" maxlength="100" required />
    <x-projects.execution-input name="issuing_authority" label="Cơ quan ban hành" maxlength="255" required />
    <x-projects.execution-input type="date" name="issued_on" label="Ngày ban hành" required />
    <x-projects.execution-input type="date" name="effective_on" label="Ngày hiệu lực nếu có" />
</div>
<x-projects.execution-input name="subject" label="Trích yếu" maxlength="255" required />
<x-projects.execution-input type="file" name="file" label="Tệp văn bản (PDF/DOCX)" accept=".pdf,.docx" required />
