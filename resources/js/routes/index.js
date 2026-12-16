import baseLayouts from "../views/layouts/baseLayouts";
import pageNotFound from "../views/pageNotFound";
import dashboardPage from "../views/dashboardPage";
import profile from "../views/users/profile";
import moduleList from "../views/rbac/moduleList";
import roleList from "../views/rbac/roleList";
import rolePermissions from "../views/rbac/rolePermissions";
import generalSettingForm from "../views/componentConfigure/generalSettingForm";
import locationList from "../views/settings/locationList";
import categoryList from "../views/marketplace/categoryList";
import moderationList from "../views/marketplace/moderationList";
import memberList from "../views/marketplace/memberList";
import userList from "../views/users/userList";
import bannerList from "../views/marketplace/bannerList";
import reportList from "../views/marketplace/reportList";
import contactMessageList from "../views/marketplace/contactMessageList";
import inquiryList from "../views/marketplace/inquiryList";
import matrimonyDashboard from "../views/matrimony/matrimonyDashboard";
import matrimonyProfileList from "../views/matrimony/profileList";
import matrimonyPhotoList from "../views/matrimony/photoList";
import matrimonyVerificationList from "../views/matrimony/verificationList";
import matrimonyPaymentList from "../views/matrimony/paymentList";
import matrimonySubscriptionList from "../views/matrimony/subscriptionList";
import matrimonyContactRequestList from "../views/matrimony/contactRequestList";
import matrimonyReportList from "../views/matrimony/reportList";
import matrimonyStoryList from "../views/matrimony/storyList";
import matrimonyPlanList from "../views/matrimony/planList";
import matrimonyCatalogList from "../views/matrimony/catalogList";
import matrimonyServiceList from "../views/matrimony/serviceList";
import matrimonyLeadList from "../views/matrimony/leadList";
import matrimonySystemPages from "../views/matrimony/systemPages";

const routes = [
    {
        path: "/admin/",
        component: baseLayouts,
        children: [
            { path: "", redirect: "dashboard" },
            { path: "dashboard", name: "dashboard", component: dashboardPage, meta: { pageTitle: "Dashboard" } },
            { path: "profile", name: "profile", component: profile, meta: { pageTitle: "My profile" } },

            { path: "pet-mart/moderation", name: "petmart_moderation", component: moderationList, meta: { dataUrl: "api/v1/admin/moderation", pageTitle: "Listing moderation" } },
            { path: "pet-mart/listings", name: "petmart_listings", component: moderationList, meta: { dataUrl: "api/v1/admin/moderation", pageTitle: "All listings", mode: "all" } },
            { path: "pet-mart/reports", name: "petmart_reports", component: reportList, meta: { dataUrl: "api/v1/admin/reports", pageTitle: "Listing reports" } },
            { path: "pet-mart/inquiries", name: "petmart_inquiries", component: inquiryList, meta: { pageTitle: "Inquiries" } },
            { path: "content/messages", name: "content_messages", component: contactMessageList, meta: { dataUrl: "api/v1/admin/contact-messages", pageTitle: "Contact messages" } },
            { path: "pet-mart/members", name: "petmart_members", component: memberList, meta: { dataUrl: "api/v1/admin/members", pageTitle: "Members" } },
            { path: "pet-mart/users", redirect: "/admin/pet-mart/members" },
            { path: "pet-mart/categories", name: "petmart_categories", component: categoryList, meta: { dataUrl: "api/v1/admin/categories", pageTitle: "Categories" } },
            { path: "content/banners", name: "content_banners", component: bannerList, meta: { dataUrl: "api/v1/admin/banners", pageTitle: "Banners" } },

            { path: "users", name: "users", component: userList, meta: { dataUrl: "api/v1/admin/users", pageTitle: "Users" } },
            { path: "role", name: "role", component: roleList, meta: { dataUrl: "api/roles", pageTitle: "Roles" } },
            { path: "role_permissions", name: "role_permissions", component: rolePermissions, meta: { dataUrl: "api/role_permissions", pageTitle: "Role permissions" } },
            { path: "module", name: "module", component: moduleList, meta: { dataUrl: "api/modules", pageTitle: "Modules" } },
            { path: "locations", name: "locations", component: locationList, meta: { pageTitle: "Locations" } },
            { path: "general_setting", name: "general_setting", component: generalSettingForm, meta: { dataUrl: "api/general_setting", pageTitle: "General settings" } },

            // Banners and contact messages moved to "Website content" (shared by all websites)
            { path: "pet-mart/messages", redirect: "/admin/content/messages" },
            { path: "pet-mart/banners", redirect: "/admin/content/banners" },

            // Old links (bookmarks, notifications) from before the rename to PetMart
            { path: "marketplace/:page*", redirect: (to) => `/admin/pet-mart/${to.params.page || "moderation"}` },

            // Matrimony site (links match ModuleSeeder; API in app/Modules/Matrimony/routes/admin.php)
            { path: "matrimony/dashboard", name: "mat_dashboard", component: matrimonyDashboard, meta: { pageTitle: "Matrimony dashboard" } },
            { path: "matrimony/profiles", name: "mat_profiles", component: matrimonyProfileList, meta: { dataUrl: "api/v1/admin/matrimony/profiles", pageTitle: "Profiles" } },
            { path: "matrimony/photos", name: "mat_photos", component: matrimonyPhotoList, meta: { pageTitle: "Photo verification" } },
            { path: "matrimony/verifications", name: "mat_verifications", component: matrimonyVerificationList, meta: { dataUrl: "api/v1/admin/matrimony/verifications", pageTitle: "NID verification" } },
            { path: "matrimony/payments", name: "mat_payments", component: matrimonyPaymentList, meta: { dataUrl: "api/v1/admin/matrimony/payments", pageTitle: "Payments" } },
            { path: "matrimony/subscriptions", name: "mat_subscriptions", component: matrimonySubscriptionList, meta: { dataUrl: "api/v1/admin/matrimony/subscriptions", pageTitle: "Subscriptions" } },
            { path: "matrimony/contact-requests", name: "mat_contact_requests", component: matrimonyContactRequestList, meta: { dataUrl: "api/v1/admin/matrimony/contact-requests", pageTitle: "Contact requests" } },
            { path: "matrimony/reports", name: "mat_reports", component: matrimonyReportList, meta: { dataUrl: "api/v1/admin/matrimony/reports", pageTitle: "Profile reports" } },
            { path: "matrimony/stories", name: "mat_stories", component: matrimonyStoryList, meta: { dataUrl: "api/v1/admin/matrimony/stories", pageTitle: "Success stories" } },
            { path: "matrimony/plans", name: "mat_plans", component: matrimonyPlanList, meta: { pageTitle: "Plans & payment methods" } },
            { path: "matrimony/catalog", name: "mat_catalog", component: matrimonyCatalogList, meta: { pageTitle: "Lists & questions" } },
            { path: "matrimony/consultants", name: "mat_consultants", component: matrimonyServiceList, meta: { pageTitle: "Consultants & appointments" } },
            { path: "matrimony/leads", name: "mat_leads", component: matrimonyLeadList, meta: { dataUrl: "api/v1/admin/matrimony/leads", pageTitle: "Leads" } },
            { path: "matrimony/sms-templates", name: "mat_sms", component: matrimonySystemPages, meta: { mode: "sms", pageTitle: "SMS templates" } },
            { path: "matrimony/deletion-requests", name: "mat_deletion", component: matrimonySystemPages, meta: { mode: "deletion", pageTitle: "Account deletion" } },
            { path: "matrimony/audit", name: "mat_audit", component: matrimonySystemPages, meta: { mode: "audit", pageTitle: "Audit log" } },

            { path: "404", name: "404", component: pageNotFound, meta: { pageTitle: "Page not found" } },
        ],
    },
    { path: "*", redirect: "/admin/404" },
];

export default routes;
