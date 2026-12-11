import { Controller } from "@hotwired/stimulus";

/*
 * Editor of an article's content blocks: adds a block from the collection prototype, removes or
 * moves one, and only shows the fields of each block's type. Without script, the form still
 * works: a blank block is offered at the end.
 */
export default class extends Controller {
    static targets = ["list", "adders"];
    static values = {
        prototype: String,
        index: Number,
        remove: String,
        up: String,
        down: String,
    };

    connect() {
        this.addersTarget.hidden = false;
        this.listTarget
            .querySelectorAll(":scope > [data-block]")
            .forEach((block) => this.decorate(block));
    }

    add(event) {
        const wrapper = document.createElement("div");
        wrapper.innerHTML = this.prototypeValue
            .replace(/__name__/g, String(this.indexValue++))
            .trim();
        const block = document.createElement("div");
        block.className = "content-block";
        block.setAttribute("data-block", "");
        block.append(...wrapper.children);
        block.querySelector('select[id$="_type"]').value = event.params.type;
        this.listTarget.append(block);
        this.decorate(block);
        block
            .querySelector('textarea, input, select:not([id$="_type"])')
            ?.focus();
    }

    // The collection keeps the order of its keys: number the blocks as they are shown.
    renumber() {
        this.listTarget
            .querySelectorAll(":scope > [data-block]")
            .forEach((block, index) => {
                block.querySelectorAll("[name]").forEach((field) => {
                    field.name = field.name.replace(
                        /\[blocks\]\[\d+\]/,
                        `[blocks][${index}]`,
                    );
                });
            });
    }

    toggle(event) {
        this.show(event.target.closest("[data-block]"));
    }

    decorate(block) {
        const tools = document.createElement("div");
        tools.className = "block-tools";
        [
            [this.upValue, () => block.previousElementSibling?.before(block)],
            [this.downValue, () => block.nextElementSibling?.after(block)],
            [this.removeValue, () => block.remove()],
        ].forEach(([label, action]) => {
            const button = document.createElement("button");
            button.type = "button";
            button.className = "secondary";
            button.textContent = label;
            button.addEventListener("click", action);
            tools.append(button);
        });
        block.prepend(tools);
        this.show(block);
    }

    show(block) {
        const type = block.querySelector('select[id$="_type"]').value;
        block.querySelectorAll("[data-for]").forEach((row) => {
            row.hidden = !row.dataset.for.split(" ").includes(type);
        });
    }
}
