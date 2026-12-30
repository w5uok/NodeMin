# NodeMin release channels

- This public repository's **beta** branch holds tested community beta releases and the public `updates/beta.json` notice.
- Unfinished development is maintained separately in a private repository. Private commits do not trigger beta updates.
- The current published complete package remains **0.2.0-beta.3**. Its ZIP has not been replaced or altered. No required upgrade is declared.
- A future beta containing the built-in updater will check this public notice, display its feature and bug-fix change log, and let an administrator choose installation or keep the current version. Beta.3 predates that updater and will need a one-time normal installation of the first beta containing it.
- Release promotion publishes a tested, newly versioned complete ZIP first, verifies its download and SHA-256 checksum, then publishes the new beta notice last. No draft or development build is installed automatically.

Previously published history remains public. Beta means community testing; it is not a final stable production guarantee.
