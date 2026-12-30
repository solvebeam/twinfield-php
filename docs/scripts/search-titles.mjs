// Titles of the example pages in search results. The heading of a page stays short ("Create customer"),
// because the sidebar shows it below its group; a search result needs "Twinfield" and "PHP" to make sense.

/** Titles that do not follow from the heading, by folder in examples/. */
const titles = {
	'': 'Twinfield API examples in PHP',

	'articles/update-article-price': 'Update Twinfield article prices in PHP',

	'bank-feeds/list-psd2-feeds': 'List Twinfield PSD2 bank feeds and consent dates in PHP',

	'bank-transactions/bank-costs-with-vat': 'Book bank costs with VAT in Twinfield with PHP',
	'bank-transactions/bulk-import-with-errors': 'Import Twinfield bank transactions in bulk with PHP',
	'bank-transactions/import-bank-statement': 'Import a CSV bank statement into Twinfield with PHP',
	'bank-transactions/post-bank-transaction': 'Post a provisional Twinfield bank transaction in PHP',
	'bank-transactions/split-payment-over-invoices': 'Split a payment over Twinfield invoices in PHP',

	'browse-data/652_1-time-and-expenses-totals-per-period': 'Twinfield browse code 652_1: time totals per period',
	'browse-data/661_1-time-and-expenses-billing-per-week': 'Twinfield browse code 661_1: time billing per week',
	'browse-data/662_1-time-and-expenses-billing-per-period': 'Twinfield browse code 662_1: time billing per period',

	'budgets/budget-by-cost-center': 'Twinfield budget by cost center in PHP',
	'budgets/budget-by-project': 'Twinfield budget by project in PHP',
	'budgets/budget-vs-actual': 'Twinfield budget vs. actual amounts in PHP',

	'cash-transactions/daily-cash-register': 'Book daily cash register totals in Twinfield with PHP',

	'classic-fixed-assets/create-fixed-asset': 'Create a classic Twinfield fixed asset in PHP',
	'classic-fixed-assets/delete-fixed-asset': 'Delete a classic Twinfield fixed asset in PHP',
	'classic-fixed-assets/list-fixed-assets': 'List classic Twinfield fixed assets in PHP',
	'classic-fixed-assets/read-fixed-asset': 'Read a classic Twinfield fixed asset in PHP',
	'classic-fixed-assets/update-fixed-asset': 'Update a classic Twinfield fixed asset in PHP',

	'currencies/create-currency': 'Add a currency to Twinfield with PHP',
	'currencies/update-currency-rates': 'Update Twinfield exchange rates in PHP',

	'customers/list-changed-customers': 'List changed Twinfield customers in PHP',

	'declarations/download-vat-return': 'Download a Twinfield VAT return as XBRL in PHP',
	'declarations/list-declarations': 'List Twinfield VAT and ICT returns in PHP',

	'deleted-transactions/list-deleted-transactions': 'List deleted Twinfield transactions in PHP',

	'electronic-bank-statements/import-electronic-bank-statement': 'Import electronic bank statements into Twinfield with PHP',

	'finder/all-companies': 'Search all Twinfield companies with the Finder in PHP',
	'finder/paginate': 'Page through Twinfield Finder results in PHP',

	'getting-started/authentication': 'Create a Twinfield API client in PHP',
	'getting-started/error-handling': 'Handle Twinfield API errors in PHP',
	'getting-started/login': 'Twinfield OAuth 2.0 login example in PHP',
	'getting-started/rate-limit': 'Read the Twinfield API rate limit headers in PHP',
	'getting-started/rest-request': 'Send a Twinfield REST API request in PHP',
	'getting-started/token-info': 'Get Twinfield access token info in PHP',

	'hierarchies/bind-accounts': 'Bind accounts to a Twinfield hierarchy in PHP',
	'hierarchies/node-accounts': 'List the accounts of a Twinfield hierarchy node in PHP',
	'hierarchies/print-hierarchy-tree': 'Print a Twinfield hierarchy as a tree in PHP',
	'hierarchies/save-hierarchy': 'Create or change a Twinfield hierarchy in PHP',

	'journal-transactions/opening-balance': 'Book an opening balance in Twinfield with PHP',

	'ledger-accounts/list-ledger-accounts': 'List ledger accounts with the Twinfield REST API in PHP',

	'matching/match-transactions': 'Match Twinfield invoices and payments in PHP',
	'matching/matching-audit-trail': 'Twinfield matching audit trail in PHP',
	'matching/undo-match': 'Undo a Twinfield match in PHP',

	'offices/list-offices': 'List Twinfield offices (administrations) in PHP',
	'offices/switch-company': 'Switch between Twinfield companies in PHP',

	'pay-and-collect/finish-pay-run': 'Finish a Twinfield pay run in PHP',
	'pay-and-collect/get-pay-run': 'Get a Twinfield pay run in PHP',
	'pay-and-collect/pay-run-lifecycle': 'Twinfield pay run in PHP: from selection to payment file',

	'periods/period-of-transaction': 'Find the period of a Twinfield transaction in PHP',
	'periods/rename-period': 'Rename a Twinfield period in PHP',

	'process-xml/list-companies': 'List Twinfield companies with ProcessXml in PHP',
	'process-xml/read-dimension': 'Read a Twinfield dimension with ProcessXml in PHP',

	'purchase-transactions/credit-note': 'Book a purchase credit note in Twinfield with PHP',
	'purchase-transactions/open-invoices': 'List open Twinfield purchase invoices in PHP',

	// "Rate" alone reads as an exchange rate; these are the prices of Time & Expenses.
	'rates/create-rate': 'Create a Twinfield Time & Expenses rate in PHP',
	'rates/delete-rate': 'Delete a Twinfield Time & Expenses rate in PHP',
	'rates/list-rates': 'List Twinfield Time & Expenses rates in PHP',
	'rates/read-rate': 'Read a Twinfield Time & Expenses rate in PHP',
	'rates/search-rates': 'Search Twinfield Time & Expenses rates in PHP',
	'rates/update-rate-price': 'Change a Twinfield Time & Expenses rate in PHP',

	'reversal-transactions/read-reversal': 'Read the reversal of a Twinfield transaction in PHP',
	'reversal-transactions/reverse-journal-transaction': 'Reverse a Twinfield journal transaction in PHP',

	'sales-invoices/finalize-sales-invoice': 'Finalize a Twinfield sales invoice in PHP',

	'sales-transactions/credit-note': 'Book a sales credit note in Twinfield with PHP',
	'sales-transactions/open-invoices': 'List open Twinfield sales invoices in PHP',

	'shadow-database/incremental-load': 'Twinfield shadow database in PHP: incremental load',
	'shadow-database/initial-load': 'Twinfield shadow database in PHP: initial load',
	'shadow-database/validate-balances': 'Twinfield shadow database in PHP: validate balances',

	'spread-transactions/read-spread': 'Read the spread of a Twinfield transaction in PHP',
	'spread-transactions/spread-purchase-transaction': 'Spread Twinfield purchase costs over periods in PHP',

	'transaction-blocked-values/register-blocked-value': 'Block part of a Twinfield invoice amount in PHP',
	'transaction-blocked-values/unregister-blocked-value': 'Unblock a Twinfield invoice amount in PHP',

	'users/current-user': 'Get the current Twinfield user in PHP',

	'vat-codes/update-vat-percentage': 'Change the percentage of a Twinfield VAT code in PHP',
};

/** The title in search results of the example in examples/<dir>, with the given heading. */
export function searchTitle(dir, heading) {
	if (titles[dir]) {
		return titles[dir];
	}

	// "General ledger details (030_3)" → "Twinfield browse code 030_3 in PHP: general ledger details"
	const browseCode = dir.startsWith('browse-data/') && heading.match(/^(.+) \((\d{3}(?:_\d)?)\)$/);

	if (browseCode) {
		const [, name, code] = browseCode;
		const subject = /^(VAT|Time & Expenses)/.test(name) ? name : name[0].toLowerCase() + name.slice(1);
		const title = `Twinfield browse code ${code} in PHP: ${subject}`;

		return title.length <= 60 ? title : `Twinfield browse code ${code}: ${subject}`;
	}

	// "List customers" → "List Twinfield customers in PHP"
	const plural = heading.match(/^(List|Search) (.+)$/);

	if (plural) {
		return `${plural[1]} Twinfield ${plural[2]} in PHP`;
	}

	// "Create customer" → "Create a Twinfield customer in PHP"
	const singular = heading.match(/^(Create|Read|Update|Delete) (.+)$/);

	if (singular) {
		return `${singular[1]} a Twinfield ${singular[2]} in PHP`;
	}

	throw new Error(`examples/${dir} needs a search title in docs/scripts/search-titles.mjs.`);
}

/** Fails on titles that are double or too long for a search result, and on entries without an example. */
export function checkSearchTitles(titleByDir) {
	const seen = new Map();

	for (const [dir, title] of titleByDir) {
		if (title.length > 60) {
			throw new Error(`The search title of examples/${dir} is ${title.length} characters, the maximum is 60: ${title}`);
		}

		if (seen.has(title)) {
			throw new Error(`examples/${dir} and examples/${seen.get(title)} have the same search title: ${title}`);
		}

		seen.set(title, dir);
	}

	for (const dir of Object.keys(titles)) {
		if (!titleByDir.has(dir)) {
			throw new Error(`docs/scripts/search-titles.mjs has a title for examples/${dir}, which does not exist.`);
		}
	}
}
