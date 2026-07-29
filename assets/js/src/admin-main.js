/**
 * Shared admin chrome entry — imports the shell modules quick-view
 * actually uses.
 *
 * Quick-view doesn't need a Zypento API connection, so it skips the
 * dashboard fetcher (no Dashboard panel to populate). Plugins that
 * DO need a connection (cart-recovery, future siblings) import
 * `./admin/dashboard` here as well.
 */
import './admin/settings';
