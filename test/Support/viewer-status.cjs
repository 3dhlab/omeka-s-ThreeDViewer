// Minimal live region for the three renderer suites. Keep the title and recovery text separate.
const assert = require('node:assert/strict');

function withStatus(element) {
    for (const [key, label] of Object.entries(element.dataset)) {
        if (key.startsWith('error')) {
            element.dataset[key + 'Help'] = 'Help for ' + label;
        }
    }
    element.replaceChildren = function (title, help) {
        assert.equal(title.tagName, 'STRONG');
        assert.equal(help, ' Help for ' + title.textContent);
        this.firstElementChild = title;
        this.textContent = title.textContent + help;
    };
    return element;
}

const createElement = tag => ({ tagName: tag.toUpperCase() });

module.exports = { withStatus, createElement };
