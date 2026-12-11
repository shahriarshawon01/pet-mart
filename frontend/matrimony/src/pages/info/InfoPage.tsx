import type { ReactNode } from 'react';
import { Link } from 'react-router-dom';
import { useTitle } from '@/hooks/useTitle';
import { Container } from '@/components/ui/Container';
import { Button } from '@/components/ui/Button';
import { SITE_NAME } from '@/lib/format';

function Page({ title, children }: { title: string; children: ReactNode }) {
  useTitle(title);
  return (
    <Container className="max-w-3xl py-10 sm:py-14">
      <h1 className="text-3xl font-extrabold tracking-tight">{title}</h1>
      <div className="mt-6 space-y-4 text-[15px] leading-relaxed text-ink/85 [&_h2]:mt-8 [&_h2]:text-lg [&_h2]:font-bold [&_h2]:text-ink [&_li]:ml-5 [&_li]:list-disc">{children}</div>
    </Container>
  );
}

/* NOTE: Terms and Privacy below are plain-language placeholders. Have them reviewed by a qualified lawyer before launch. */

export const About = () => (
  <Page title={`About ${SITE_NAME}`}>
    <p>{SITE_NAME} helps families in Bangladesh and abroad find a suitable life partner through detailed biodata, human moderation and privacy-first contact sharing.</p>
    <h2>What makes it different</h2>
    <ul><li>Every profile and photo is reviewed before it goes live.</li><li>Optional NID verification with a visible badge.</li><li>Phone numbers are shared only when the other member approves.</li><li>Members control who can see their photos.</li></ul>
  </Page>
);

export const Safety = () => (
  <Page title="Safety tips">
    <ul>
      <li>Never send money, mobile recharge or gifts to someone you have not met in person with family.</li>
      <li>Keep conversations on the site until you are comfortable.</li>
      <li>Verify education, job and family details independently before any commitment.</li>
      <li>Meet first in a public place, with a family member present.</li>
      <li>Use Report and Block if someone asks for money, pressures you or behaves badly. Our team reviews every report.</li>
    </ul>
  </Page>
);

export const Faq = () => (
  <Page title="Frequently asked questions">
    <h2>Is it free?</h2><p>Creating a biodata, browsing and a small number of interests are free. Paid plans add more interests, contact requests and chat. See <Link to="/plans" className="font-semibold text-primary">plans</Link>.</p>
    <h2>Why is my profile not visible yet?</h2><p>New profiles are reviewed by our team, usually within a day. You will get an SMS when it is approved.</p>
    <h2>How do I pay?</h2><p>Pay with bKash, Nagad or Rocket, then enter the Transaction ID and a screenshot. We check it and activate your plan.</p>
    <h2>Who can see my phone number?</h2><p>Only members whose contact request you approve. You can share a guardian's number instead.</p>
  </Page>
);

export const Terms = () => (
  <Page title="Terms of use">
    <p className="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Draft text for development. The final terms must be prepared by a qualified lawyer.</p>
    <h2>Eligibility</h2><p>Members must meet the legal minimum age for marriage in Bangladesh (18 for women, 21 for men) and use the site only to look for marriage.</p>
    <h2>Your information</h2><p>Information in your biodata must be true. Profiles found to be false may be suspended.</p>
    <h2>Conduct</h2><p>Harassment, requests for money and sharing other members' details without consent are not allowed.</p>
  </Page>
);

export const Privacy = () => (
  <Page title="Privacy policy">
    <p className="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Draft text for development. The final policy must be prepared by a qualified lawyer.</p>
    <h2>What we collect</h2><p>Your mobile number, biodata, photos, optional NID documents, and payment references you submit.</p>
    <h2>Who sees it</h2><p>Biodata is shown to members according to your settings. Contact details are shared only after your approval. NID documents are seen only by our verification staff.</p>
    <h2>Deleting your account</h2><p>You can request deletion from Settings. Your profile is removed within 7 days.</p>
  </Page>
);

export const NotFound = () => (
  <Page title="Page not found">
    <p>The page you are looking for does not exist or has moved.</p>
    <Button to="/">Go home</Button>
  </Page>
);
