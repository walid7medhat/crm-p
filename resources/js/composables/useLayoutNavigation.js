import { computed } from 'vue';
import { isLuxvantBrand } from '@/composables/useBrand.js';

/** Route prefixes grouped by main sidebar module */
export const LAYOUT_MODULES = {
  DASHBOARD: 'dashboard',
  CRM: 'crm',
  CALCULATOR: 'calculator',
  HR: 'hr',
  MARKETING: 'marketing',
  AGENTS: 'agents',
  LISTINGS: 'listings',
  SETTINGS: 'settings',
};

export const CALCULATOR_PREFIXES = [
  '/settings/roi-calculator',
  '/settings/roe-calculator',
];

export const CRM_PREFIXES = ['/kanban', '/kanban_deal'];

export const CRM_SECTIONS = {
  LEAD: 'lead',
  DEAL: 'deal',
  LISTINGS: 'listings',
};

export const KANBAN_ACTIVE_TAB_KEY = 'kanban_active_tab';
export const CRM_SECTION_KEY = 'crm_active_section';
export const DEAL_TYPE_KEY = 'kanban_deal_type';
export const MARKETING_TAB_KEY = 'marketing_active_tab';
export const MARKETING_TAB_IDS = ['production', 'design', 'content', 'bookings', 'calendar', 'analytics', 'tracking'];
export const MARKETING_TRACKING_ALLOWED_USER_IDS = [58];
export const LAST_LISTINGS_PATH_KEY = 'layout_last_listings_path';

const LISTINGS_INVENTORY_PATHS = [
  '/alllisting',
  '/my-listing',
  '/archive',
  '/property-details',
  '/properties',
  '/properties-map',
  '/property-form',
  '/developers',
  '/add-developer',
  '/owners',
  '/property_types',
  '/add-property_type',
  '/unit_views',
  '/add-unit_view',
  '/layout_types',
  '/add-layout_type',
  '/areas',
  '/add-area',
  '/features',
  '/add-features',
  '/projects',
  '/add-projects',
];

const NOTIFY_ME_PATHS = ['/notify-me'];

const VIEWINGS_PATHS = ['/my-viewings'];

const REQUESTS_ADMIN_PATHS = ['/all-requests'];

const REQUESTS_USER_PATHS = [
  '/my-requests',
  '/my-orders',
  '/hotDeal-requests',
  '/need-approve-requests',
];

const ALL_LISTINGS_MATCH_PATHS = [
  ...LISTINGS_INVENTORY_PATHS,
  ...NOTIFY_ME_PATHS,
  ...VIEWINGS_PATHS,
  ...REQUESTS_ADMIN_PATHS,
  ...REQUESTS_USER_PATHS,
];

const HR_PREFIXES = ['/hr'];

const MARKETING_PREFIXES = ['/marketing'];

const AGENTS_PREFIXES = ['/users', '/add-user', '/team-tree', '/view-profile', '/invited'];

const LISTINGS_PREFIXES = [
  '/alllisting',
  '/my-listing',
  '/property-form',
  '/notify-me',
  '/archive',
  '/properties-map',
  '/property-details',
  '/properties',
  '/my-requests',
  '/my-orders',
  '/all-requests',
  '/hotDeal-requests',
  '/need-approve-requests',
  '/my-viewings',
  '/developers',
  '/add-developer',
  '/owners',
  '/property_types',
  '/add-property_type',
  '/unit_views',
  '/add-unit_view',
  '/layout_types',
  '/add-layout_type',
  '/areas',
  '/add-area',
  '/features',
  '/add-features',
  '/projects',
  '/add-projects',
];

const SETTINGS_PREFIXES = [
  '/osint-search',
  '/logs',
  '/settings/maintenance',
  '/system-overview',
  '/system-explorer',
  '/attendance-monthly-reports',
  '/roles',
  '/add-role',
  '/lead-reports',
  '/lead-source-report',
  '/lead-pool-report',
  '/lead-pool-settings',
  '/owner-financial-intelligence',
  '/accountant',
  '/lead-export',
  '/daily-leads-report',
  '/agent-performance',
  '/sales-intelligence',
  '/investment-analysis',
  '/settings',
  '/tracking',
  '/admin/chat',
  '/suggestion',
  '/import-pitrix',
  '/area-coordinates',
  '/project-map',
  '/email',
];

function pathMatches(path, prefixes) {
  return prefixes.some((prefix) => path === prefix || path.startsWith(`${prefix}/`));
}

const LISTINGS_FORM_PATHS = [
  '/property-form',
  '/add-developer',
  '/add-property_type',
  '/add-unit_view',
  '/add-layout_type',
  '/add-area',
  '/add-features',
  '/add-projects',
];

/**
 * Request/approval-management pages under the listings prefix — not listings browse
 * pages. Visiting one of these must not overwrite the remembered "Listings" entry, or
 * the top-level sidebar link gets stuck pointing at a requests inbox instead of All
 * Listing.
 */
const LISTINGS_REQUEST_PATHS = [
  '/my-requests',
  '/my-orders',
  '/all-requests',
  '/hotDeal-requests',
  '/need-approve-requests',
  '/my-viewings',
];

function withPropertyCompareTab(tabs) {
  if (!Array.isArray(tabs) || !tabs.length) return tabs;
  if (tabs.some((tab) => tab.id === 'compare' || tab.path === '/property-compare')) return tabs;
  return [
    ...tabs,
    {
      id: 'compare',
      label: 'Compare',
      type: 'compare',
      matchPaths: [],
      icon: 'lucide:git-compare',
    },
  ];
}

/** List pages only — detail/create/edit forms must not overwrite the remembered listings entry. */
export function isListingsRememberablePath(path) {
  if (!path || !pathMatches(path, LISTINGS_PREFIXES)) return false;
  if (path === '/property-details' || path.startsWith('/property-details/')) return false;
  if (path === '/property-compare') return false;
  if (LISTINGS_FORM_PATHS.includes(path)) return false;
  if (path.endsWith('/edit')) return false;
  if (LISTINGS_REQUEST_PATHS.includes(path)) return false;
  // Projects and Owners are their own sections reachable from the Listings dropdown, not
  // the Listings table itself — visiting either must not hijack the top-level "Listings"
  // sidebar link into reopening them afterward. That link should always land on All Listing.
  if (path === '/projects' || path.startsWith('/projects/')) return false;
  if (path === '/owners' || path.startsWith('/owners/') || path === '/add-owner') return false;
  return true;
}

export function isDashboardRoute(path) {
  return path === '/' || path === '/home' || path === '';
}

export function resolveCrmSection(path) {
  if (pathMatches(path, LISTINGS_PREFIXES)) return CRM_SECTIONS.LISTINGS;
  if (path === '/kanban_deal' || path.startsWith('/kanban_deal/')) return CRM_SECTIONS.DEAL;
  if (path === '/kanban' || path.startsWith('/kanban/')) return CRM_SECTIONS.LEAD;
  return null;
}

export function rememberCrmSection(section) {
  if (!section || !Object.values(CRM_SECTIONS).includes(section)) return;
  try {
    localStorage.setItem(CRM_SECTION_KEY, section);
  } catch {
    /* ignore */
  }
}

export function getRememberedCrmSection() {
  try {
    const stored = localStorage.getItem(CRM_SECTION_KEY);
    if (stored && Object.values(CRM_SECTIONS).includes(stored)) return stored;
  } catch {
    /* ignore */
  }
  return CRM_SECTIONS.LEAD;
}

export function getCrmSectionEntryPath(section, ctx = {}) {
  if (section === CRM_SECTIONS.DEAL) return '/kanban_deal';
  if (section === CRM_SECTIONS.LISTINGS) {
    return getListingsEntryPath('/alllisting');
  }
  return '/kanban';
}

export function getCrmEntryPath(ctx = {}) {
  return getCrmSectionEntryPath(getRememberedCrmSection(), ctx);
}

export function getListingsEntryPath(fallback = '/alllisting') {
  try {
    const stored = localStorage.getItem(LAST_LISTINGS_PATH_KEY);
    if (stored && isListingsRememberablePath(stored)) return stored;
  } catch {
    /* ignore */
  }
  return fallback;
}

export function rememberListingsPath(path) {
  if (!isListingsRememberablePath(path)) return;
  try {
    localStorage.setItem(LAST_LISTINGS_PATH_KEY, path);
  } catch {
    /* ignore */
  }
}

export function resolveActiveModule(path) {
  if (isDashboardRoute(path)) return LAYOUT_MODULES.DASHBOARD;
  if (pathMatches(path, CRM_PREFIXES) || pathMatches(path, LISTINGS_PREFIXES)) {
    return LAYOUT_MODULES.CRM;
  }
  if (pathMatches(path, CALCULATOR_PREFIXES)) return LAYOUT_MODULES.CALCULATOR;
  if (pathMatches(path, HR_PREFIXES)) return LAYOUT_MODULES.HR;
  if (pathMatches(path, MARKETING_PREFIXES)) return LAYOUT_MODULES.MARKETING;
  if (pathMatches(path, AGENTS_PREFIXES)) return LAYOUT_MODULES.AGENTS;
  if (pathMatches(path, SETTINGS_PREFIXES)) return LAYOUT_MODULES.SETTINGS;
  return null;
}

export function isPathActive(currentPath, targetPath) {
  if (targetPath === '/') return currentPath === '/' || currentPath === '/home';
  return currentPath === targetPath || currentPath.startsWith(`${targetPath}/`);
}

export function isTabActive(currentPath, tab) {
  const paths = tab.matchPaths || [tab.path];
  return paths.some((p) => isPathActive(currentPath, p));
}

/**
 * Header sub-navigation tabs — context-aware per CRM section or module.
 */
export function buildHeaderTabs(module, ctx = {}, crmSection = null) {
  const { isAdmin, isSuperAdmin, isCustomAdmin, isShowOnlyListing, hasPermission,isHr } = ctx;

  if (module === LAYOUT_MODULES.CRM && crmSection) {
    return buildCrmSectionHeaderTabs(crmSection, ctx);
  }

  if (module === LAYOUT_MODULES.AGENTS) {
    const tabs = [
      {
        id: 'list',
        label: 'Agents List',
        type: 'route',
        path: '/users',
        matchPaths: ['/users', '/view-profile', '/team-tree', '/invited'],
      },
    ];
    if (!hasPermission || hasPermission('users-create')) {
      tabs.push({
        id: 'create',
        label: 'Add Agent',
        type: 'route',
        path: '/add-user',
        matchPaths: ['/add-user'],
      });
    }
    return tabs;
  }

  // Marketing boards switch in-page (like Deal types): the page listens for `marketing-tab-change`.
  if (module === LAYOUT_MODULES.MARKETING) {
    const { isAdmin, isSuperAdmin, user } = ctx;
    const tabs = [
      { id: 'production', label: 'Production', type: 'marketing-tab', icon: 'lucide:clapperboard' },
      { id: 'design', label: 'Design', type: 'marketing-tab', icon: 'lucide:palette' },
      { id: 'content', label: 'Content', type: 'marketing-tab', icon: 'lucide:file-text' },
      { id: 'bookings', label: 'Bookings', type: 'marketing-tab', icon: 'lucide:calendar-check-2' },
      { id: 'calendar', label: 'Calendar', type: 'marketing-tab', icon: 'lucide:calendar-days' },
      { id: 'analytics', label: 'Analytics', type: 'marketing-tab', icon: 'lucide:bar-chart-3' },
    ];
    const canTracking =
      isSuperAdmin
      || isAdmin
      || MARKETING_TRACKING_ALLOWED_USER_IDS.includes(Number(user?.id));
    if (canTracking) {
      tabs.push({ id: 'tracking', label: 'Tracking Sheets', type: 'marketing-tab', icon: 'lucide:sheet' });
    }
    return tabs;
  }

  if (module === LAYOUT_MODULES.CALCULATOR) {
    return [
      {
        id: 'roi',
        label: 'ROI Calculator',
        type: 'route',
        path: '/settings/roi-calculator',
        matchPaths: ['/settings/roi-calculator'],
      },
      {
        id: 'roe',
        label: 'ROE Calculator',
        type: 'route',
        path: '/settings/roe-calculator',
        matchPaths: ['/settings/roe-calculator'],
      },
    ];
  }

  if (module === LAYOUT_MODULES.SETTINGS) {
    const tabs = [];

    if (isAdmin) {
      tabs.push({
        id: 'system',
        label: 'System & Logs',
        type: 'route',
        path: '/system-overview',
        matchPaths: ['/system-overview', '/system-explorer', '/logs', '/osint-search', '/agent-performance', '/attendance-monthly-reports', '/project-map', '/import-pitrix', '/area-coordinates'],
      });
    }

    if (!hasPermission || hasPermission('roles-list')) {
      tabs.push({
        id: 'roles',
        label: 'Roles & Access',
        type: 'route',
        path: '/roles',
        matchPaths: ['/roles', '/add-role', '/assign-role', '/role-access'],
      });
    }

    const insightPaths = [
      '/lead-reports',
      '/lead-source-report',
      '/lead-pool-report',
      '/lead-pool-settings',
      '/owner-financial-intelligence',
      '/lead-export',
      '/daily-leads-report',
      '/sales-intelligence',
      '/investment-analysis',
      '/settings/city-investments',
      '/settings/lead-scoring',
      '/settings/kanban',
      '/settings/stage-visibility',
    ];
    // Insights module: admin/super_admin only.
    if (isAdmin || isSuperAdmin) {
      tabs.push({
        id: 'insights',
        label: 'Insights',
        type: 'route',
        path: isSuperAdmin ? '/lead-reports' : '/settings/lead-scoring',
        matchPaths: insightPaths,
      });
    }

    // All Chats (every conversation in the system): super_admin only.
    if (isSuperAdmin) {
      tabs.push({
        id: 'chat',
        label: 'Chat',
        type: 'route',
        path: '/admin/chat',
        matchPaths: ['/admin/chat'],
      });
    }

    tabs.push({
      id: 'suggestions',
      label: 'Suggestions',
      type: 'route',
      path: '/suggestion',
      matchPaths: ['/suggestion'],
    });

    return tabs;
  }

  return [];
}

export function buildCrmSectionHeaderTabs(section, ctx = {}) {
  const { isAdmin, isSuperAdmin, isShowOnlyListing, hasPermission, user } = ctx; 

  if (section === CRM_SECTIONS.LEAD) {
    // accountant: Converted-stage leads only — no Lead Pool.
    // …nor for an agent whose Lead Pool was turned off (Lead Pool Settings page).
    if (user?.roles?.includes('accountant') || user?.lead_pool_enabled === false) {
      return [{ id: 'leads', label: 'Lead', type: 'event' }];
    }
    return [
      { id: 'leads', label: 'Lead', type: 'event' },
      { id: 'lead-pool', label: 'Lead Pool', type: 'event' },
    ];
  }

  if (section === CRM_SECTIONS.DEAL) {
    return [
      { id: 'primary', label: 'Primary', type: 'deal-type' },
      { id: 'secondary', label: 'Secondary', type: 'deal-type' },
      { id: 'rental', label: 'Rental', type: 'deal-type' },
    ];
  }

   // branch_admin: All Listings only — no My Listing / Notify Me / Requests / Hot Deals /
   // Viewings. The Dubai branch admin also gets Need Approval (they approve Dubai listings).
   if (section === CRM_SECTIONS.LISTINGS && !isShowOnlyListing && user?.roles?.includes('branch_admin')) {
    const { listingTabCounts = {} } = ctx;
    const tabs = [
      {
        id: 'listings',
        label: 'Listings',
        type: 'route',
        path: '/alllisting',
        // '/owners' gets its own tab below — leave it out here, otherwise isTabActive
        // lights up both tabs at once on that route.
        matchPaths: LISTINGS_INVENTORY_PATHS.filter((p) => p !== '/owners'),
        count: listingTabCounts.listings || 0,
      },
    ];
    if (user?.is_dubai_listing_approver) {
      tabs.push({
        id: 'need-approve-requests',
        label: 'Need Approval Listings',
        type: 'route',
        path: '/need-approve-requests',
        matchPaths: ['/need-approve-requests'],
        count: listingTabCounts.needApprove || 0,
      });
    }
    return withPropertyCompareTab(tabs);
  }

  if (section === CRM_SECTIONS.LISTINGS && isShowOnlyListing) {
    return withPropertyCompareTab([
      {
        id: 'listings',
        label: 'Listings',
        type: 'route',
        path: '/alllisting',
        matchPaths: ['/alllisting'],
      },
    ]);
  }

   if (section === CRM_SECTIONS.LISTINGS && !isShowOnlyListing) {
    const canList = !hasPermission || hasPermission('listings-list');
    const { listingTabCounts = {} } = ctx;

    // Agents get their own My Listing tab; admins / super admins see All Listings only —
    // except Luxvant admins, who add listings themselves.
    const showMyListings = (!isAdmin && !isSuperAdmin) || (isLuxvantBrand() && !isSuperAdmin);

    const tabs = [];

    if (showMyListings) {
      tabs.push({
        id: 'my-listing',
        label: 'My Listing',
        type: 'route',
        path: '/my-listing',
        matchPaths: ['/my-listing'],
        count: listingTabCounts.myListings || 0,
      });
    }
    if (canList) {
      tabs.push({
        id: 'notify-me',
        label: 'Notify Me',
        type: 'route',
        path: '/notify-me',
        matchPaths: NOTIFY_ME_PATHS,
      });
    }

    const canListOwners = !hasPermission || hasPermission('owners-list');

    if (isAdmin) {
      tabs.push({
        id: 'requests',
        label: 'Requests',
        type: 'route',
        path: '/all-requests',
        matchPaths: REQUESTS_ADMIN_PATHS,
        count: listingTabCounts.requests || 0,
      });

      if (canListOwners) {
        tabs.push({
          id: 'owners',
          label: 'Owners',
          type: 'route',
          path: '/owners',
          matchPaths: ['/owners', '/add-owner'],
          count: 0,
        });
      }

      if (user?.is_listing_team && 
          (user.roles?.includes('super_admin') || 
           user.roles?.includes('admin') || 
           user.roles?.includes('team_lead') || 
           user.roles?.includes('manager'))) {
        tabs.push({
          id: 'hotDeal-requests',
          label: 'Hot Deal Requests',
          type: 'route',
          path: '/hotDeal-requests',
          matchPaths: ['/hotDeal-requests'],
          count: 0,
        });
      }
      
      // ✅ إضافة Need Approval Listings للأدمن (نفس البرمشن)
      // branch_admin: approves Dubai listings (the API only returns the ones they may approve).
      // is_dubai_listing_approver is also true for Luxvant admins (they approve Luxvant listings).
      if ( user.roles?.includes('super_admin') || user.roles?.includes('branch_admin') || user?.is_dubai_listing_approver || (user?.is_listing_team &&
          (
           user.roles?.includes('manager') ||
           user.roles?.includes('team_lead')))) {
        tabs.push({
          id: 'need-approve-requests',
          label: 'Need Approval Listings',
          type: 'route',
          path: '/need-approve-requests',
          matchPaths: ['/need-approve-requests'],
          count: 0,
        });
      }
      
      tabs.push({
        id: 'viewings',
        label: 'Viewings',
        type: 'route',
        path: '/my-viewings',
        matchPaths: VIEWINGS_PATHS,
        count: listingTabCounts.viewings || 0,
      });
      
    } else if (canList) {
      tabs.push({
        id: 'requests',
        label: 'Requests',
        type: 'route',
        path: '/my-requests',
        matchPaths: ['/my-requests'],
        count: listingTabCounts.requests || 0,
      });

      tabs.push({
        id: 'orders',
        label: 'My Orders',
        type: 'route',
        path: '/my-orders',
        matchPaths: ['/my-orders'],
        count: listingTabCounts.orders || 0,
      });

      if (canListOwners) {
        tabs.push({
          id: 'owners',
          label: 'Owners',
          type: 'route',
          path: '/owners',
          matchPaths: ['/owners', '/add-owner'],
          count: 0,
        });
      }

      if (user?.is_listing_team &&
          (user.roles?.includes('super_admin') || 
           user.roles?.includes('admin') || 
           user.roles?.includes('team_lead') || 
           user.roles?.includes('manager'))) {
        tabs.push({
          id: 'hotDeal-requests',
          label: 'Hot Deal Requests',
          type: 'route',
          path: '/hotDeal-requests',
          matchPaths: ['/hotDeal-requests'],
          count: 0,
        });
      }
      
      if (user.roles?.includes('branch_admin') || (user?.is_listing_team &&
          (user.roles?.includes('super_admin') ||
           user.roles?.includes('manager') ||
           user.roles?.includes('team_lead')))) {
        tabs.push({
          id: 'need-approve-requests',
          label: 'Need Approval Listings',
          type: 'route',
          path: '/need-approve-requests',
          matchPaths: ['/need-approve-requests'],
          count: 0,
        });
      }
      
      tabs.push({
        id: 'viewings',
        label: 'Viewings',
        type: 'route',
        path: '/my-viewings',
        matchPaths: VIEWINGS_PATHS,
        count: listingTabCounts.viewings || 0,
      });
    }

    return withPropertyCompareTab(tabs);
  }

  return [];
}

/**
 * Top header shortcut row on the dashboard — replaces the old CRM / HRM switch.
 */
export function buildTopModuleNav(ctx = {}) {
  const can = (p) => (typeof ctx.hasPermission === 'function' ? !!ctx.hasPermission(p) : true);

  // Same rules as the sidebar / mobile dock and the router guards, so a tab never leads
  // to a page the user is bounced out of.
  // Leads & Deals: /kanban and /kanban_deal require `show-leads` (admins always pass).
  const canSeeLeadsAndDeals = !ctx.isShowOnlyListing && !ctx.isHr && (!!ctx.isAdmin || can('show-leads'));
  // Listings: hidden for roles without the module (e.g. accountant); otherwise only super
  // admins, listing-only users, or anyone holding `listings-list` (admins need it too).
  const canSeeListings = !ctx.hideListings && (!!ctx.isSuperAdmin || !!ctx.isShowOnlyListing || can('listings-list'));

  const items = [
    { id: 'dashboard', label: 'Dashboard', path: '/', matchPaths: ['/', '/home'] },
    canSeeLeadsAndDeals && { id: 'leads', label: 'Leads', path: '/kanban', matchPaths: ['/kanban'] },
    canSeeListings && { id: 'property', label: 'Listings', path: '/alllisting', matchPaths: ['/alllisting', '/my-listing'] },
    canSeeLeadsAndDeals && { id: 'transaction', label: 'Deals', path: '/kanban_deal', matchPaths: ['/kanban_deal'] },
    // Accountant (won-deal commissions + ledger): super admins, or the view-accountant-page permission.
    (!!ctx.isSuperAdmin || (typeof ctx.hasPermission === 'function' && ctx.hasPermission('view-accountant-page') === true)) && { id: 'accountant', label: 'Accountant', path: '/accountant', matchPaths: ['/accountant'] },
  ];
  return items.filter(Boolean);
}

export function isTopModuleNavActive(currentPath, activeModule, item) {
  const paths = item.matchPaths || (item.path ? [item.path] : []);
  if (isDashboardRoute(currentPath) || activeModule === LAYOUT_MODULES.DASHBOARD) {
    return paths.some((p) => isPathActive(currentPath, p));
  }
  if (item.matchModules?.length && item.matchModules.includes(activeModule)) {
    return true;
  }
  return paths.some((p) => isPathActive(currentPath, p));
}

/**
 * Merge property/inventory items into the Listings sidebar dropdown (ordered sections).
 */
export function buildListingsSidebarSections(sections) {
  const order = [
    { key: 'listings', title: 'Listings', iconKey: 'listings' },
    { key: 'projects', title: 'Projects', iconKey: 'projects' },
    { key: 'requests', title: 'Requests', iconKey: 'requests' },
    { key: 'developers', title: 'Developers', iconKey: 'developers' },
    { key: 'owners', title: 'Owners', iconKey: 'owners' },
    { key: 'property_types', title: 'Property Types', iconKey: 'property_types' },
    { key: 'features', title: 'Features', iconKey: 'features' },
    { key: 'unit_views', title: 'Unit Views', iconKey: 'unit_views' },
    { key: 'layout_types', title: 'Layout Types', iconKey: 'layout_types' },
    { key: 'areas', title: 'Areas', iconKey: 'areas' },
  ];

  return order
    .map(({ key, title, iconKey }) => {
      const items = sections[key] || [];
      if (!items.length) return null;
      return { key, title, iconKey, items };
    })
    .filter(Boolean);
}

export function buildSettingsSidebarSections(sections) {
  const order = [
    { key: 'system', title: 'System' },
    { key: 'roles', title: 'Roles & Access' },
    { key: 'tools', title: 'Investment Tools' },
    { key: 'insights', title: 'Insights' },
    { key: 'chat', title: 'Chat' },
    { key: 'other', title: 'More' },
  ];

  return order
    .map(({ key, title }) => {
      const items = sections[key] || [];
      if (!items.length) return null;
      return { key, title, items };
    })
    .filter(Boolean);
}

export function useLayoutNavigation(route, ctxRef) {
  const activeModule = computed(() => resolveActiveModule(route.path));

  const headerTabs = computed(() =>
    buildHeaderTabs(activeModule.value, ctxRef?.value ?? ctxRef ?? {}),
  );

  return {
    activeModule,
    headerTabs,
    LAYOUT_MODULES,
  };
}
