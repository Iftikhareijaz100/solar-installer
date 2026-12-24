# Builds the free solar quotation template offered on the quotation guide.
from openpyxl import Workbook
from openpyxl.styles import Font, PatternFill, Alignment, Border, Side

wb = Workbook()
ws = wb.active
ws.title = 'Quotation'
for col, w in zip('ABCDE', (5, 46, 10, 16, 18)):
    ws.column_dimensions[col].width = w

bold = Font(bold=True)
head = PatternFill('solid', fgColor='0F3D3E')
fill = PatternFill('solid', fgColor='FFF6DB')  # cells to type in
line = Side(style='thin', color='B7C4C4')
box = Border(left=line, right=line, top=line, bottom=line)
wrap = Alignment(wrap_text=True, vertical='top')

def label(row, text, fill_to='E'):
    ws[f'A{row}'] = text
    ws[f'A{row}'].font = bold
    ws.merge_cells(f'A{row}:B{row}')
    ws.merge_cells(f'C{row}:{fill_to}{row}')
    for c in 'CDE'[:'CDE'.index(fill_to) + 1]:
        ws[f'{c}{row}'].fill = fill
        ws[f'{c}{row}'].border = Border(bottom=line)

ws['A1'] = 'SOLAR SYSTEM QUOTATION'
ws['A1'].font = Font(bold=True, size=18, color='0F3D3E')
ws.merge_cells('A1:E1')
r = 3
for t in ('Your company name', 'Address and city', 'Phone / WhatsApp', 'Quotation number', 'Date', 'Price valid until',
          'Customer name', 'Customer address', 'Electricity company', 'Sanctioned load (kW)', 'Phase (single or three)', 'System size (kW)'):
    label(r, t)
    r += 1

r += 1
top = r
for c, t in enumerate(('No.', 'Item, brand and model', 'Qty', 'Rate (Rs)', 'Amount (Rs)'), 1):
    cell = ws.cell(r, c, t)
    cell.font = Font(bold=True, color='FFFFFF'); cell.fill = head; cell.border = box
items = ('Solar panels (brand, model, watts)', 'Inverter (brand, model, kW)', 'Battery, if any (type, capacity)',
         'Mounting structure', 'DC and AC cables', 'Breakers, protection and distribution box', 'Earthing',
         'Installation and testing', 'Net billing paperwork', 'Transport', '', '')
first = r + 1
for i, name in enumerate(items, 1):
    r += 1
    values = (i, name, None, None, f'=IF(AND(ISNUMBER(C{r}),ISNUMBER(D{r})),C{r}*D{r},"")')
    for c, v in enumerate(values, 1):
        cell = ws.cell(r, c, v); cell.border = box; cell.alignment = wrap
        if c in (2, 3, 4):
            cell.fill = fill
    ws[f'D{r}'].number_format = ws[f'E{r}'].number_format = '#,##0'
last = r
for t, f in (('Subtotal', f'=SUM(E{first}:E{last})'), ('Discount', None), ('Tax, if charged', None), ('Total', None)):
    r += 1
    ws[f'D{r}'] = t; ws[f'D{r}'].font = bold
    ws[f'E{r}'] = f; ws[f'E{r}'].number_format = '#,##0'; ws[f'E{r}'].border = box
    if f is None and t != 'Total':
        ws[f'E{r}'].fill = fill
ws[f'E{r}'] = f'=E{r-3}-N(E{r-2})+N(E{r-1})'
ws[f'E{r}'].font = bold

r += 2
for t in ('Payment terms', 'Delivery and installation time', 'Panel product warranty (given by, years)',
          'Panel performance warranty (given by, years)', 'Inverter warranty (given by, years)',
          'Battery warranty (given by, years)', 'Workmanship warranty (years)', 'NOT included in this price'):
    label(r, t)
    ws.row_dimensions[r].height = 30
    ws[f'C{r}'].alignment = wrap
    r += 1
r += 1
ws[f'A{r}'] = 'Any output or savings figure is an estimate. It depends on usage, tariff, weather and the rules in force.'
ws[f'A{r}'].font = Font(italic=True, size=9); ws.merge_cells(f'A{r}:E{r}')
r += 3
ws[f'A{r}'] = 'Company signature'; ws[f'D{r}'] = 'Customer signature'

ws.page_setup.paperSize = ws.PAPERSIZE_A4
ws.page_setup.fitToWidth = 1
ws.page_setup.fitToHeight = 1
ws.sheet_properties.pageSetUpPr.fitToPage = True
ws.print_area = f'A1:E{r}'
wb.save('public/downloads/solar-quotation-format.xlsx')
print('total formula in E', first, last)
