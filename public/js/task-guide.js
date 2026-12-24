const input = document.getElementById('task-input');
const template = document.getElementById('task-template');
const output = document.getElementById('task-prompt');
function preparePrompt() {
    output.textContent = template.textContent.trim() + '\n\n' + input.value;
}
document.getElementById('task-prepare')?.addEventListener('click', preparePrompt);
input?.addEventListener('input', preparePrompt);
