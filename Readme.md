This plugin provides an enriched wrapper of TCPDF (VFTCPDF) along
with other PDF related tools.

Since 4.5.0 (2026111300) the plugin NO LONGER ships its own copy of TCPDF.
The TCPDF library is always the one of Moodle core (lib/tcpdf, loaded through
lib/pdflib.php), and VFTCPDF is a pure subclass of it. This removes any class
precedence conflict, and the core patch (__patch) is not needed any more.
Extra fonts of the plugin are kept in the fonts directory and loaded with
explicit paths.

__reference directory contains the original moodle files that served
as reference for patching. They may differ from your installation as
they have been snapshoted at development time.

__patch directory contains replacement patched files, with all patches marked
with //PATCH+. //PATCH- markers.

All APL patches can be managed by our report_patches Report plugin, for long term
maintenance of a patched installation.

Official plugin documentation at : https://ma.formation-enligne.com/course/view.php?id=2162
X.X.0004 - 2026-11-18
Fix: extra fonts that only ship a regular file (such as firasans) are also registered in bold, italic and bold italic, simulated from the regular file. Bold or italic text in these fonts no longer fails with "TCPDF ERROR: Could not include font definition file".

X.X.0005 - 2026-11-18
Perf: the extra fonts of local/aplpdf/fonts are no longer all registered by init() but resolved on demand by AddFont() (setFont() or css font-family), and listed in getFontsList() so html content can use them. Each document only loads and embeds the fonts it uses (a one page certificate goes from about 3 s and 2.4 MB to 0.4 s and 300 KB), which avoids gateway timeouts on bulk exports. The unused pdfa fonts no longer raise TCPDF warnings. Missing bold or italic variants are still simulated from the regular file.

X.X.0006 - 2026-12-27
Coding style: the PSR12 operator spacing rules are now disabled at the top of the PHP files, as string concatenations are
written without spaces. No functional change.
Coding style: the header docblock of the PHP files is now followed by a single blank line.

X.X.0007 - 2026-12-29
Fix: tcpdf_print_image() now prints the image of the requested component, file area and item, instead of always the header image of local_shop.
Coding style: the plugin now passes the Moodle code checker and the PHPDoc checker (docblocks, short arrays, line lengths, file headers). The protected properties doc_format, doc_orientation and image_scale of VFTCPDF are renamed docformat, docorientation and imagescale. The public method names are unchanged.
