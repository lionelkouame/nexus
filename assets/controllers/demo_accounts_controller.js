import { Controller } from "@hotwired/stimulus";

/*
 * The demo accounts of the sign-in page (development only): copies a value and filters the list.
 * It holds no account: they come from the server, which only gives them in development. Without
 * script, the accounts can still be read and used.
 */
export default class extends Controller {
    static targets = ["filter", "group", "account", "empty"];
    static values = { copied: String };

    async copy({ currentTarget: button, params }) {
        if (!(await this.write(String(params.text)))) {
            return;
        }
        button.dataset.label ??= button.textContent;
        button.textContent = this.copiedValue;
        clearTimeout(this.timer);
        this.timer = setTimeout(() => {
            this.element
                .querySelectorAll("button[data-label]")
                .forEach((other) => (other.textContent = other.dataset.label));
        }, 1400);
    }

    /* The Clipboard API only exists on secure pages: over http, the value is selected instead. */
    async write(text) {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch {
            const area = document.createElement("textarea");
            area.value = text;
            area.readOnly = true;
            this.element.append(area);
            area.select();
            const copied = document.execCommand("copy");
            area.remove();
            return copied;
        }
    }

    filter() {
        const words = this.simplify(this.filterTarget.value)
            .split(/\s+/)
            .filter(Boolean);
        this.accountTargets.forEach((account) => {
            const text = this.simplify(account.textContent);
            account.hidden = !words.every((word) => text.includes(word));
        });
        let found = false;
        this.groupTargets.forEach((group, index) => {
            const matches = group.querySelector("li:not([hidden])") !== null;
            found ||= matches;
            group.hidden = !matches;
            group.open = words.length > 0 ? matches : index === 0;
        });
        this.emptyTarget.hidden = found;
    }

    simplify(text) {
        return text
            .normalize("NFD")
            .replace(/\p{Diacritic}/gu, "")
            .toLowerCase();
    }
}
