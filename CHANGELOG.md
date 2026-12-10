# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.3.0] - 2026-12-10

### Added

- `find()` on `BudgetResource`, `FixedAssetResource`, `HierarchyResource` and `LedgerAccountResource`: null instead of a not-found exception, like the other resources and twinfield-js.
- `BudgetResource::get()`, the same as `getById()`, like the other REST resources.
- `TwinfieldException`, implemented by every exception of the SDK, so one `catch` catches them all, like `TwinfieldError` in twinfield-js.
- `InvalidatableAccessTokenProvider`, implemented by `RefreshTokenAccessTokenProvider`: when Twinfield refuses an access token before it expires (HTTP 401 or fault 354 `TokenInvalid`, e.g. a revoked token), the client calls `invalidate()` and sends the request once more with a new access token. A refused token means Twinfield did nothing, so this is safe for changes too.
- `AccessDeniedException` has the properties `status` and `wwwAuthenticate`, also for REST requests, like `AccessDeniedError` in twinfield-js.
- `FinderMessage::$codeName`: the code as Twinfield sent it.
- `RefreshTokenAccessTokenProvider` takes an `onRefreshToken` closure, called with the new refresh token when Twinfield rotates it, like `onRefreshToken` in twinfield-js.
- `FinderResult::$messages`: the `Warning` and `Informational` messages of a Finder search, which were dropped. Errors still throw a `FinderException`.
- `RateLimitRetryClient` adds up to 10% jitter to its wait, so clients that hit the rate limit at the same time do not retry at the same time. Pass `random` to make the wait predictable in tests.

### Changed

- Messages of invalid input end with the value and "given", e.g. `Pay run ID must be 1 or more, 0 given.`, instead of "got", like the other messages and twinfield-js.
- A request that needs a company on a client without one, or a company that is not in the offices of the user, throws a `CompanyException` instead of a plain `LogicException`, like `CompanyError` in twinfield-js. It extends `LogicException`, so existing `catch` blocks still work.
- The client only sends the access token to a cluster URL with `https` on `twinfield.com` or a subdomain of it, and throws an `UntrustedClusterUrlException` for another one, e.g. from a tampered token cache. Pass `isTrustedClusterUrl` to `Twinfield::create()` to allow a proxy.
- `FinderMessage::$code` is `null` for an error code that Twinfield added after this version, instead of the search failing with an `UnexpectedResponseException` that hid the message. Its constructor also takes the code as a string.

### Deprecated

- `BudgetResource::getById()`: use `get()`.

### Removed

- `Soap\SoapEnvelopeBuilder`, which was not used and still described the old session headers.

### Fixed

- Requests refuse text with a character that XML does not allow, such as U+0001 from a copied text, or that is not valid UTF-8, with an `InvalidArgumentException` that names the element or attribute. Twinfield refused the whole (bulk) request.
- `Twinfield::companyId()` lists the offices without company, so an unknown company code gives the `LogicException` "not in the offices of the user" instead of a `ClassicServiceFaultException` with code 359.
- `RefreshTokenAccessTokenProvider` caches a refreshed access token under the old and the new refresh token. It cached it under the old one only, so after Twinfield rotated the refresh token, the next request with the new one never found the cached access token.
- A SOAP response with HTTP status 400 or higher but without SOAP fault throws an `UnexpectedResponseException` instead of counting as success.
- A response that is not SOAP throws an `UnexpectedResponseException` instead of a plain `RuntimeException`; it still extends `RuntimeException`.
- SOAP responses with a missing element or a value that is not a number or boolean, e.g. `<TotalRows>abc</TotalRows>`, throw an `UnexpectedResponseException` instead of being read as `0` or failing with a `TypeError` or `LogicException`.
- `SalesInvoiceResource::get()`, `find()` and `finalize()` refuse an invoice number below 1 with an `InvalidArgumentException` before sending it.
- `ProcessXmlResult` checks that the SOAP payload is a `<ProcessXmlStringResponse>`.
- A ProcessXml request of more than 10 MB is parsed with `LIBXML_PARSEHUGE`, like the responses.
- The `LogicException` for a SOAP class without `#[SoapName]` names the attribute, not its full class name.
- The REST API readers refuse a date that does not exist, such as `2026-02-31`, with an `UnexpectedResponseException`. `DateTimeImmutable` turned it into 3 March.
- `Retry-After` given as an HTTP date, such as `Wed, 10 Dec 2026 12:00:00 GMT`, is read as the seconds until then, and header values with whitespace around them are read too. Before, both were ignored and the default wait was used.

## [0.2.0] - 2026-11-12

### Changed

- The OAuth 2.0 provider moved to its own package, `solvebeam/oauth2-twinfield`, which the SDK requires. `OAuth2\Provider\Twinfield`, `OAuth2\Provider\TwinfieldResourceOwner` and `OAuth2\Scope` keep their class names.
- `RefreshTokenAccessTokenProvider` moved from the `OAuth2` to the `Authentication` namespace, and accepts every provider that extends `OAuth2\Provider\AbstractTwinfieldProvider`.
- `AccessTokenValidation` has the properties `organisationId` and `organisationCode` instead of `organisation`. `Twinfield::organisation()` still returns the `Organisation`.
- `getAccessTokenValidation()` throws `OAuth2\UnexpectedResponseException` instead of `UnexpectedResponseException` when a claim is missing.

## [0.1.0] - 2026-11-10

First release.

### Added

- Backward compatibility: the transport layer is marked `@internal` and is not part of the public API: `SoapClient`, `RestClient`, the SOAP envelope and request classes, `XmlBuilder`, `XmlElement`, `XmlValue`, `JsonWriter`, `Twinfield::call()` and the mapping methods on models (`fromXml()`, `toXml()`, `fromResult()`, `fromFinderRow()`, …). Use the resources, or `Twinfield::processXml()`, `query()`, `process()` and `rest()`.

#### Client and authentication

- `Twinfield` client for the Twinfield web services, built on PSR-7, PSR-17 and PSR-18. Requires PHP 8.3 or higher with the `bcmath`, `dom`, `libxml`, `mbstring` and `simplexml` extensions.
- OAuth2 and OpenID Connect login, with access token providers that refresh the access token.
- Organisations and companies: every model knows its organisation and company, select a company with `Twinfield::company()`.
- Scopes for OpenID Connect and the REST API.
- Errors from the Twinfield guidelines: `AccessDeniedException`, `ClassicServiceFaultException` and `CommandQueryFaultException` for SOAP faults, `NotFoundException` and `AlreadyExistsException` per resource, and `UnexpectedResponseException` for responses that don't match what we expect.
- Rate limits: `RateLimitExceededException` with the rate limit headers, `Twinfield::lastRateLimit()` and the opt-in `RateLimitRetryClient`.

#### Value objects

- `Amount` (2 decimals) and `UnitPrice` (4 decimals) for money as numeric strings with bcmath.
- `Period` and `PeriodDetails` to link transactions to years and periods.
- `EmailAddress` with the Twinfield e-mail address validation, used for users and addresses of customers and suppliers.
- `Guid` for company and other GUIDs of the REST API.

#### Companies, periods and users

- Offices (companies): list, search and read all settings (`OfficeResource`).
- Years and periods of a company (`PeriodResource`).
- Users: search, read, create, update, delete and activate, and the current user (`UserResource`).
- Finder: all Finder types, the `company` option, organisation-wide searches and `FinderException`.

#### Master data

Search, read, create, update and delete (where Twinfield supports it):

- Activities (`ActivityResource`), projects (`ProjectResource`) and rates (`RateResource`).
- Customers (`CustomerResource`) and suppliers (`SupplierResource`), including `changes()` since a date.
- Cost centres (`CostCenterResource`).
- Balance sheet and profit and loss accounts (`GeneralLedgerAccountResource`).
- Dimension groups (`DimensionGroupResource`) and dimension types (`DimensionTypeResource`).
- Currencies (`CurrencyResource`) and VAT codes (`VatCodeResource`).
- Bank books (`BankBookResource`) and cash books (`CashBookResource`).
- Classic fixed assets (`ClassicFixedAssetResource`) and asset methods (`AssetMethodResource`).
- Articles with sub-articles (`ArticleResource`).
- Budgets and budget vs. actual (`BudgetResource`).

#### Transactions

- Sales, purchase and journal transactions.
- Bank and cash transactions, with matching on detail lines.
- Reversal transactions (`ReversalTransactionResource`).
- Spread transactions (`SpreadTransactionResource`) and time entries (`TimeEntryResource`).
- Sales invoices (`SalesInvoiceResource`).
- Deleted transactions (`DeletedTransactionResource`).
- Transaction blocked values (`TransactionBlockedValueResource`).

#### Other services

- Electronic bank statements: read and create (`ElectronicBankStatementResource`).
- Browse data with `Twinfield::browse()` and `Twinfield::browseDefinitions()`.
- Declarations: VAT, ICT and tax group returns (`DeclarationResource`).
- Hierarchies (reporting structures) (`HierarchyResource`).
- Matching and undo match, and the matching audit trail (`MatchingResource`).
- Pay & Collect (`PayAndCollectResource`).
- XML web services (ProcessXml): send requests as string and read the raw response.

#### REST API

- `RestClient` with JSON reading and writing, the company GUID and paged searches.
- Ledger accounts (`LedgerAccountResource`).
- Posting rules (`PostingRuleResource`) and PSD2 bank feeds (`BankFeedResource`).
- The new fixed assets module (`FixedAssetResource`).
- Sales articles with `find()` and `save()` (`SalesArticleResource`).
- Budgets: lines, totals, spreading, import and export, and spreading templates (`SpreadingTemplateResource`).

[unreleased]: https://github.com/solvebeam/twinfield-php/compare/v0.3.0...HEAD
[0.3.0]: https://github.com/solvebeam/twinfield-php/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/solvebeam/twinfield-php/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/solvebeam/twinfield-php/releases/tag/v0.1.0
