import { Controller } from '@hotwired/stimulus';

// Gives a Symfony UX Chart.js chart the money format of its currency on the axis and in the tooltips.
// Chart.js options cannot carry functions from the server, so they are added here, before the chart is created.
export default class extends Controller {
    static values = { currency: String, locale: String };

    preConnect(event) {
        const money = new Intl.NumberFormat(this.localeValue, {
            style: 'currency',
            currency: this.currencyValue,
            maximumFractionDigits: 2,
        });
        const options = event.detail.options;

        options.scales.y.ticks.callback = (value) => money.format(value);
        options.plugins.tooltip.callbacks = {
            label: (context) => `${context.dataset.label}: ${money.format(context.parsed.y)}`,
        };
    }
}
