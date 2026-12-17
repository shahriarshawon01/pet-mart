import type { ReactNode } from 'react';
import { COMPANY_DOMAIN } from '@/lib/format';

/*
 * Page frame for the biodata PDF. The print styles set the page margin to 0, which stops the browser
 * from printing its own header and footer (date, page title, localhost/URL, page number). This table
 * puts our own space back: browsers repeat <thead> and <tfoot> on every printed page, so each page
 * gets a top margin and a footer with the company domain. On screen only the content shows.
 */
export function PrintFrame({ code, children }: { code: string; children: ReactNode }) {
  return (
    <table className="w-full border-collapse">
      <thead className="hidden print:table-header-group">
        <tr><td><div className="h-[10mm]" /></td></tr>
      </thead>
      <tfoot className="hidden print:table-footer-group">
        <tr>
          <td>
            <div className="flex h-[12mm] items-center justify-between text-[10px] text-zinc-500">
              <span className="font-semibold tracking-wide text-zinc-700">www.{COMPANY_DOMAIN}</span>
              <span>Biodata {code}</span>
            </div>
          </td>
        </tr>
      </tfoot>
      <tbody>
        <tr><td className="p-0 align-top">{children}</td></tr>
      </tbody>
    </table>
  );
}
