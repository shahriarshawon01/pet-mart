import { Suspense, lazy, useEffect } from 'react';
import { Outlet, Route, Routes, useLocation } from 'react-router-dom';
import { Toaster } from 'sonner';
import { Navbar } from '@/components/layout/Navbar';
import { Footer } from '@/components/layout/Footer';
import { BottomNav } from '@/components/layout/BottomNav';
import { AccountLayout } from '@/components/layout/AccountLayout';
import { GuestOnly, RequireAuth } from '@/components/layout/Guards';
import { Container } from '@/components/ui/Container';
import { Skeleton } from '@/components/ui/Card';
import { About, Faq, NotFound, Privacy, Safety, Terms } from '@/pages/info/InfoPage';

const Home = lazy(() => import('@/pages/Home'));
const Login = lazy(() => import('@/pages/Login'));
const Search = lazy(() => import('@/pages/Search'));
const ProfileDetail = lazy(() => import('@/pages/ProfileDetail'));
const Plans = lazy(() => import('@/pages/Plans'));
const Stories = lazy(() => import('@/pages/Stories'));
const Dashboard = lazy(() => import('@/pages/account/Dashboard'));
const ProfileEditor = lazy(() => import('@/pages/account/ProfileEditor'));
const Interests = lazy(() => import('@/pages/account/Inbox').then((m) => ({ default: m.Interests })));
const ContactRequests = lazy(() => import('@/pages/account/Inbox').then((m) => ({ default: m.ContactRequests })));
const Shortlist = lazy(() => import('@/pages/account/Shortlist'));
const OpenedProfiles = lazy(() => import('@/pages/account/OpenedProfiles'));
const Messages = lazy(() => import('@/pages/account/Messages'));
const MyPlan = lazy(() => import('@/pages/account/MyPlan'));
const Verification = lazy(() => import('@/pages/account/Verification'));
const Blocked = lazy(() => import('@/pages/account/Blocked'));
const Settings = lazy(() => import('@/pages/account/Settings'));

function ScrollToTop() {
  const { pathname } = useLocation();
  useEffect(() => { window.scrollTo(0, 0); }, [pathname]);
  return null;
}

const Fallback = () => <Container className="space-y-4 py-10"><Skeleton className="h-10 w-1/3" /><Skeleton className="h-64" /></Container>;

export default function App() {
  return (
    <div className="flex min-h-screen flex-col bg-background print:min-h-0 print:bg-white">
      <Toaster richColors position="top-center" />
      <ScrollToTop />
      <Navbar />
      <main className="pb-safe-nav flex-1">
        <Suspense fallback={<Fallback />}>
          <Routes>
            <Route path="/" element={<Home />} />
            <Route path="/search" element={<Search />} />
            <Route path="/profile/:code" element={<ProfileDetail />} />
            <Route path="/plans" element={<Plans />} />
            <Route path="/stories" element={<Stories />} />
            <Route path="/about" element={<About />} />
            <Route path="/safety" element={<Safety />} />
            <Route path="/faq" element={<Faq />} />
            <Route path="/terms" element={<Terms />} />
            <Route path="/privacy" element={<Privacy />} />
            <Route path="/login" element={<GuestOnly><Login /></GuestOnly>} />

            <Route element={<RequireAuth><AccountLayout /></RequireAuth>}>
              <Route path="/dashboard" element={<Dashboard />} />
              <Route path="/account" element={<Outlet />}>
                <Route path="profile" element={<ProfileEditor />} />
                <Route path="interests" element={<Interests />} />
                <Route path="contact-requests" element={<ContactRequests />} />
                <Route path="shortlist" element={<Shortlist />} />
                <Route path="opened" element={<OpenedProfiles />} />
                <Route path="messages" element={<Messages />} />
                <Route path="plan" element={<MyPlan />} />
                <Route path="verification" element={<Verification />} />
                <Route path="blocked" element={<Blocked />} />
                <Route path="settings" element={<Settings />} />
              </Route>
            </Route>
            <Route path="*" element={<NotFound />} />
          </Routes>
        </Suspense>
      </main>
      <Footer />
      <BottomNav />
    </div>
  );
}
