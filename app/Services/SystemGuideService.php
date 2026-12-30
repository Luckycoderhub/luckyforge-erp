<?php

namespace App\Services;

use App\Models\User;

class SystemGuideService
{
    public function getGuideModulesForUser(User $user): array
    {
        return array_values(array_filter(
            $this->getAllGuideModules(),
            function (array $module) use ($user): bool {
                if ($user->isAdmin() || empty($module['gate'])) {
                    return true;
                }

                foreach ((array) $module['gate'] as $permission) {
                    if ($user->can($permission)) {
                        return true;
                    }
                }

                return false;
            }
        ));
    }

    public function getAllGuideModules(): array
    {
        return [
            [
                'id' => 'hrms_workspace',
                'title' => 'Shift Attendance & Workplace Check-In',
                'category' => 'Workforce & HRMS',
                'badge' => 'Self-Service',
                'icon' => 'clock',
                'gate' => null,
                'target_roles' => ['All employees'],
                'summary' => 'Clock in and out at your assigned workplace, review your shift time, and request leave.',
                'workflow_nodes' => [
                    ['label' => 'Open Workspace', 'icon' => '🧭', 'desc' => 'Open My Workspace and allow the device to access your location when prompted.'],
                    ['label' => 'Confirm Zone', 'icon' => '📍', 'desc' => 'Check that the shift indicator shows you are inside the assigned work perimeter.'],
                    ['label' => 'Punch In/Out', 'icon' => '⏱️', 'desc' => 'Record your start or end time only when you are within the approved workplace radius.'],
                    ['label' => 'Review Shift', 'icon' => '✅', 'desc' => 'Check the attendance record before ending your work session.'],
                ],
                'walkthrough' => [
                    [
                        'step' => 1,
                        'title' => 'Open My Workspace',
                        'click_action' => 'Open Workforce & HRMS, then choose My Workspace.',
                        'required_fields' => 'Location permission is required on mobile and tablet devices.',
                        'result' => 'Your attendance workspace shows the active shift and current geofence status.',
                    ],
                    [
                        'step' => 2,
                        'title' => 'Check the workplace indicator',
                        'click_action' => 'Verify the geofence status before you punch in or out.',
                        'required_fields' => 'Current device GPS position and approved workplace radius.',
                        'result' => 'The system confirms whether you are inside the designated work boundary.',
                    ],
                    [
                        'step' => 3,
                        'title' => 'Start or finish your shift',
                        'click_action' => 'Choose Punch In when your shift starts or Punch Out when it ends.',
                        'required_fields' => 'Shift assignment and valid workplace location.',
                        'result' => 'Attendance is recorded in the employee log without manual edits.',
                    ],
                ],
                'decisions' => [
                    'trigger' => 'The system checks your current location before allowing a punch action.',
                    'branches' => [
                        ['status' => 'Approved', 'badge_color' => 'emerald', 'condition' => 'Your device is inside the assigned workplace radius.', 'outcome' => 'Attendance is accepted and time is saved.'],
                        ['status' => 'Needs Correction', 'badge_color' => 'amber', 'condition' => 'The device has weak or missing GPS signal.', 'outcome' => 'Try again after enabling location permissions and moving closer to the plant.'],
                        ['status' => 'Blocked', 'badge_color' => 'rose', 'condition' => 'You are outside the approved perimeter.', 'outcome' => 'Punch in and punch out are disabled until the employee re-enters the workplace zone.'],
                    ],
                ],
                'example' => [
                    'title' => 'Mandideep morning shift',
                    'text' => 'Amit reaches the Mandideep plant at 8:55 AM. His device confirms he is within the workplace boundary, so he clocks in. His shift record shows the recorded start time.',
                ],
                'pitfalls' => [
                    'Location access must be enabled when the workplace requires a location check.',
                    'Do not clock in or out from outside the marked workplace area.',
                ],
                'steps' => [
                    ['step' => 1, 'title' => 'Open My Workspace', 'desc' => 'Open Workforce & HRMS, then choose My Workspace. Allow location access when your device asks.'],
                    ['step' => 2, 'title' => 'Check the workplace indicator', 'desc' => 'Make sure the status says you are inside the workplace zone. If you are outside the allowed area, move closer to the plant before clocking in or out.'],
                    ['step' => 3, 'title' => 'Start or finish your shift', 'desc' => 'Choose Punch In when your shift starts. At the end of your shift, choose Punch Out. Check the recorded time before leaving.'],
                ],
                'action_route' => 'hrms.workspace',
                'action_label' => 'Open My Workspace',
            ],
            [
                'id' => 'crm_leads',
                'title' => 'Customer Inquiries & Sales Follow-Up',
                'category' => 'CRM & Commercial',
                'badge' => 'Sales',
                'icon' => 'users',
                'gate' => ['crm.view', 'crm.lead.create'],
                'target_roles' => ['Sales Representative', 'Sales Manager'],
                'summary' => 'Record a customer inquiry, keep follow-up notes together, and move a confirmed opportunity into an order.',
                'workflow_nodes' => [
                    ['label' => 'Capture Lead', 'icon' => '📝', 'desc' => 'Log the company, contact, need, and next follow-up date.'],
                    ['label' => 'Qualify', 'icon' => '🔎', 'desc' => 'Review the requirement and decide if it is a valid opportunity.'],
                    ['label' => 'Proposal', 'icon' => '📦', 'desc' => 'Send the offer and track customer responses.'],
                    ['label' => 'Convert', 'icon' => '✅', 'desc' => 'Move the approved opportunity into an order.'],
                ],
                'walkthrough' => [
                    [
                        'step' => 1,
                        'title' => 'Record the inquiry',
                        'click_action' => 'Open CRM Leads and choose New Lead.',
                        'required_fields' => 'Business name, contact details, need summary, and next follow-up date.',
                        'result' => 'The lead record becomes visible in the active sales pipeline.',
                    ],
                    [
                        'step' => 2,
                        'title' => 'Keep the follow-up current',
                        'click_action' => 'Update the opportunity stage after every new call or visit.',
                        'required_fields' => 'Opportunity status, note history, and promised follow-up date.',
                        'result' => 'The team can track progress and next actions from a single record.',
                    ],
                    [
                        'step' => 3,
                        'title' => 'Create an order after confirmation',
                        'click_action' => 'Convert the agreed opportunity into a sales order.',
                        'required_fields' => 'Customer acceptance, terms, and final quantity or service scope.',
                        'result' => 'The order is ready for commercial review and fulfillment.',
                    ],
                ],
                'decisions' => [
                    'trigger' => 'The sales representative decides how to advance the opportunity.',
                    'branches' => [
                        ['status' => 'Qualified', 'badge_color' => 'emerald', 'condition' => 'The requirement matches the product or service scope.', 'outcome' => 'Move the record to proposal and follow-up.'],
                        ['status' => 'Waiting', 'badge_color' => 'amber', 'condition' => 'The customer needs more information or a price review.', 'outcome' => 'Add a follow-up note and keep the opportunity active.'],
                        ['status' => 'Lost', 'badge_color' => 'rose', 'condition' => 'The customer does not proceed or declines the offer.', 'outcome' => 'Close the opportunity with the reason and keep the record for reference.'],
                    ],
                ],
                'example' => [
                    'title' => 'Govindpura fabrication inquiry',
                    'text' => 'Suryakamal Fabrications in Govindpura asks for 500 sheet-metal brackets. The sales representative records the request, shares the offer, and updates the opportunity after receiving the customer purchase order.',
                ],
                'pitfalls' => [
                    'Do not mark an opportunity won until the customer has confirmed the offer.',
                    'If an order is blocked for an overdue balance, ask the commercial manager to review it.',
                ],
                'steps' => [
                    ['step' => 1, 'title' => 'Record the inquiry', 'desc' => 'Open CRM Leads and choose New Lead. Enter the business name, contact details, what they need, and the next follow-up date.'],
                    ['step' => 2, 'title' => 'Keep the follow-up current', 'desc' => 'Update the opportunity as the conversation progresses: new inquiry, contacted, qualified, proposal shared, or won. Add a note after each important call or visit.'],
                    ['step' => 3, 'title' => 'Create an order after confirmation', 'desc' => 'After the customer confirms the offer, use Convert to Sales Order if it is available. Review quantities, price, delivery details, and customer before saving.'],
                ],
                'action_route' => 'crm.leads.index',
                'action_label' => 'Open CRM Leads',
            ],
            [
                'id' => 'manufacturing_bom',
                'title' => 'Production Materials & Work Orders',
                'category' => 'Production & Engineering',
                'badge' => 'Manufacturing',
                'icon' => 'box',
                'gate' => ['manufacturing.view', 'manufacturing.bom.view'],
                'target_roles' => ['Production Manager', 'Quality Inspector', 'Project Manager'],
                'summary' => 'Check which materials are needed for a product, review the approved recipe, and follow the production order.',
                'workflow_nodes' => [
                    ['label' => 'Draft BOM', 'icon' => '📐', 'desc' => 'Define the material list and quantities for the finished product.'],
                    ['label' => 'Price Check', 'icon' => '💰', 'desc' => 'Validate the cost mix and consumption assumptions.'],
                    ['label' => 'Approve', 'icon' => '🛡️', 'desc' => 'Lock the revision and release it to production.'],
                    ['label' => 'Release Order', 'icon' => '🏭', 'desc' => 'Issue stock and execute the work order on the shop floor.'],
                ],
                'walkthrough' => [
                    [
                        'step' => 1,
                        'title' => 'Choose the finished product',
                        'click_action' => 'Open Bills of Materials and select the product and required quantity.',
                        'required_fields' => 'Product code, revision, and planned quantity.',
                        'result' => 'The working material list is loaded with the correct version.',
                    ],
                    [
                        'step' => 2,
                        'title' => 'Review the required materials',
                        'click_action' => 'Check the material list and the expected handling or yield loss.',
                        'required_fields' => 'Component quantity, unit of measure, and any quality restrictions.',
                        'result' => 'The production team verifies all input materials before release.',
                    ],
                    [
                        'step' => 3,
                        'title' => 'Release the production work',
                        'click_action' => 'Approve the BOM and issue the work order to the floor.',
                        'required_fields' => 'Authorized sign-off and warehouse stock availability.',
                        'result' => 'The job is ready for manufacturing execution.',
                    ],
                ],
                'decisions' => [
                    'trigger' => 'The engineering and production team review the BOM before work begins.',
                    'branches' => [
                        ['status' => 'Approved', 'badge_color' => 'emerald', 'condition' => 'Material list matches the product revision and stock availability.', 'outcome' => 'The work order can be released to production.'],
                        ['status' => 'Revision Needed', 'badge_color' => 'amber', 'condition' => 'A component is missing or a quantity is incorrect.', 'outcome' => 'The BOM returns to engineering for a corrected version.'],
                        ['status' => 'Rejected', 'badge_color' => 'rose', 'condition' => 'The design is not fit for production or has a stock risk.', 'outcome' => 'The order is held until an approved revision is created.'],
                    ],
                ],
                'example' => [
                    'title' => 'Fabricating a laser enclosure',
                    'text' => 'A one-unit enclosure order calls for four 2 mm cold-rolled steel sheets and 18 metres of square tubing. The production team checks the material list and availability before releasing the work.',
                ],
                'pitfalls' => [
                    'Do not change a material list that is already being used for active production; ask the production manager about a revised version.',
                    'Record actual material use and finished quantity so stock remains accurate.',
                ],
                'steps' => [
                    ['step' => 1, 'title' => 'Choose the finished product', 'desc' => 'Open Bills of Materials and select the product and quantity to be made. Confirm that the correct product version is selected.'],
                    ['step' => 2, 'title' => 'Review the required materials', 'desc' => 'Check each material, its quantity, and any expected cutting or handling loss. Ask Engineering if a material or quantity is unclear.'],
                    ['step' => 3, 'title' => 'Release the production work', 'desc' => 'After an authorized person approves the material list, create or release the work order. Confirm that the warehouse has the materials before production starts.'],
                ],
                'action_route' => 'manufacturing.boms.index',
                'action_label' => 'Open Bills of Materials',
            ],
            [
                'id' => 'field_service',
                'title' => 'Service Visits & Customer Sign-Off',
                'category' => 'Maintenance & Services',
                'badge' => 'Field Ops',
                'icon' => 'wrench',
                'gate' => ['services.view', 'warranties.view', 'warranties.claim.create'],
                'target_roles' => ['Service Technician', 'Quality Inspector', 'Service Manager'],
                'summary' => 'Record a machine problem, document work and parts used, and capture the customer’s confirmation.',
                'workflow_nodes' => [
                    ['label' => 'Open Ticket', 'icon' => '📞', 'desc' => 'Capture the asset, issue, and customer details.'],
                    ['label' => 'Inspect', 'icon' => '🔧', 'desc' => 'List the diagnosis, root cause, and service steps.'],
                    ['label' => 'Repair', 'icon' => '🛠️', 'desc' => 'Log labor, parts, and customer-visible status updates.'],
                    ['label' => 'Close', 'icon' => '✍️', 'desc' => 'Collect sign-off and prepare closing documents.'],
                ],
                'walkthrough' => [
                    [
                        'step' => 1,
                        'title' => 'Open a service ticket',
                        'click_action' => 'Choose the customer, plant, and machine before describing the issue.',
                        'required_fields' => 'Customer account, machine asset, and the service problem statement.',
                        'result' => 'The ticket moves into the job queue with a clear service request.',
                    ],
                    [
                        'step' => 2,
                        'title' => 'Record the visit',
                        'click_action' => 'Add technician notes, parts used, and the work completed on-site.',
                        'required_fields' => 'Visit date, labor details, and any replacement parts or warranty references.',
                        'result' => 'The service record shows exactly what was done and when.',
                    ],
                    [
                        'step' => 3,
                        'title' => 'Ask the customer to confirm',
                        'click_action' => 'Capture the contact sign-off before closing the work order.',
                        'required_fields' => 'Customer confirmation and signature or digital approval.',
                        'result' => 'The service team closes the job with a verified customer acknowledgment.',
                    ],
                ],
                'decisions' => [
                    'trigger' => 'The service manager decides whether the repair is accepted and billable.',
                    'branches' => [
                        ['status' => 'Approved', 'badge_color' => 'emerald', 'condition' => 'The repair meets the service agreement and customer sign-off is complete.', 'outcome' => 'The ticket can move to invoicing or warranty closure.'],
                        ['status' => 'Needs Follow-Up', 'badge_color' => 'amber', 'condition' => 'The machine still needs diagnosis or a missing part before closure.', 'outcome' => 'The field team returns to the service record for revision.'],
                        ['status' => 'Rejected', 'badge_color' => 'rose', 'condition' => 'The complaint is invalid, out of warranty, or not approved for coverage.', 'outcome' => 'The ticket is closed with the applicable reason and customer notice.'],
                    ],
                ],
                'example' => [
                    'title' => 'Press brake repair in Mandideep',
                    'text' => 'A technician visits a Mandideep factory to repair a press brake. The ticket records the replaced valve, the work performed, and the plant supervisor’s sign-off before billing is reviewed.',
                ],
                'pitfalls' => [
                    'Do not close the ticket before recording the work performed and customer confirmation.',
                    'Confirm the warranty or service agreement before promising that a repair is covered.',
                    'SAC 9987 is an example for maintenance services. Finance should confirm the correct service code and applicable GST rate before the invoice is issued.',
                ],
                'steps' => [
                    ['step' => 1, 'title' => 'Open a service ticket', 'desc' => 'Choose the customer, plant, and machine. Describe the problem in plain words and include when it started.'],
                    ['step' => 2, 'title' => 'Record the visit', 'desc' => 'Add the technician, visit time, checks performed, work completed, and any parts used. Confirm the parts with the customer before recording them.'],
                    ['step' => 3, 'title' => 'Ask the customer to confirm', 'desc' => 'Show the completed work summary to the customer contact and capture their name and signature before closing the ticket.'],
                    ['step' => 4, 'title' => 'Prepare the charge, if needed', 'desc' => 'Review labor and parts with the service manager before creating an invoice. Confirm the correct service classification and tax details.'],
                ],
                'action_route' => 'services.tickets.index',
                'action_label' => 'Open Service Desk',
            ],
            [
                'id' => 'finance_expenses',
                'title' => 'Expense Claims & Reimbursement',
                'category' => 'Finance & Accounting',
                'badge' => 'Audit',
                'icon' => 'receipt',
                'gate' => ['expenses.view', 'expenses.create'],
                'target_roles' => ['Employees submitting claims', 'Approvers', 'Finance'],
                'summary' => 'Submit a work expense with its receipt, follow approval, and check how reimbursement is handled.',
                'workflow_nodes' => [
                    ['label' => 'Lodge Claim', 'icon' => '🧾', 'desc' => 'Add the date, purpose, amount, and receipt details.'],
                    ['label' => 'Audit', 'icon' => '👀', 'desc' => 'Review the claim with the manager or finance approver.'],
                    ['label' => 'Approve', 'icon' => '✅', 'desc' => 'Mark the reimbursement as ready for payment.'],
                    ['label' => 'Disburse', 'icon' => '🏦', 'desc' => 'Issue the approved amount to the employee.'],
                ],
                'walkthrough' => [
                    [
                        'step' => 1,
                        'title' => 'Submit the expense',
                        'click_action' => 'Open Expense Claims and choose Lodge New Claim.',
                        'required_fields' => 'Claim title, purpose, date, category, and supporting receipt.',
                        'result' => 'The claim enters the approval queue with a draft or submitted status.',
                    ],
                    [
                        'step' => 2,
                        'title' => 'Review before sending',
                        'click_action' => 'Check the amount, category, and attached documents before sending the claim.',
                        'required_fields' => 'Amount match, tax document, and expense category.',
                        'result' => 'The approver receives a complete and consistent claim for review.',
                    ],
                    [
                        'step' => 3,
                        'title' => 'Follow approval and payment',
                        'click_action' => 'Monitor the approved claim until the reimbursement is issued.',
                        'required_fields' => 'Approval outcome and payment schedule.',
                        'result' => 'The employee receives the reimbursement through the company payment process.',
                    ],
                ],
                'decisions' => [
                    'trigger' => 'The approver checks the claim and decides whether it is valid.',
                    'branches' => [
                        ['status' => 'Approved', 'badge_color' => 'emerald', 'condition' => 'The receipt, amount, and business purpose are correct.', 'outcome' => 'The claim is scheduled for payment.'],
                        ['status' => 'Needs Correction', 'badge_color' => 'amber', 'condition' => 'The document is unclear, incomplete, or assigned to the wrong category.', 'outcome' => 'The employee revises and resubmits the claim.'],
                        ['status' => 'Rejected', 'badge_color' => 'rose', 'condition' => 'The expense is not valid for reimbursement or duplicates a prior claim.', 'outcome' => 'The claim is closed and the employee is notified.'],
                    ],
                ],
                'example' => [
                    'title' => 'Travel claim for a customer visit',
                    'text' => 'A technician submits a ₹1,450 fuel and toll claim for an emergency visit near Misrod. The receipt and visit purpose are attached so Finance can review the claim.',
                ],
                'pitfalls' => [
                    'Submit a readable receipt and use the date and amount printed on it.',
                    'A paid or closed claim may no longer be editable; ask Finance if a correction is needed.',
                ],
                'steps' => [
                    ['step' => 1, 'title' => 'Submit the expense', 'desc' => 'Open Expense Claims and choose Lodge New Claim. Enter the date, amount, reason, and category, then attach a clear receipt.'],
                    ['step' => 2, 'title' => 'Review before sending', 'desc' => 'Check that the receipt amount and entered amount match. Add a short note explaining the work purpose, then submit the claim.'],
                    ['step' => 3, 'title' => 'Follow approval and payment', 'desc' => 'Your manager or Finance reviews the claim. Approved claims are paid using the company’s available reimbursement process.'],
                ],
                'action_route' => 'finance.expenses.index',
                'action_label' => 'Open Expense Claims',
            ],
            [
                'id' => 'sidebar_customizer',
                'title' => 'Personal Workspace & Navigation',
                'category' => 'Ergonomics & Customization',
                'badge' => 'Productivity',
                'icon' => 'settings',
                'gate' => ['sidebar.customize.personal', 'sidebar.manage.global', 'admin.roles.manage'],
                'target_roles' => ['Employees with personal navigation access', 'System Administrators'],
                'summary' => 'Keep frequently used screens close at hand by adjusting your own navigation without changing a colleague’s view.',
                'workflow_nodes' => [
                    ['label' => 'Open Settings', 'icon' => '⚙️', 'desc' => 'Open the sidebar settings panel from the navigation dock.'],
                    ['label' => 'Hide/Show', 'icon' => '🧩', 'desc' => 'Filter links by the screens you want visible or hidden.'],
                    ['label' => 'Search', 'icon' => '⌨️', 'desc' => 'Use the global command palette with Ctrl+K or Cmd+K.'],
                    ['label' => 'Save View', 'icon' => '💾', 'desc' => 'Keep your navigation setup active for your own login.'],
                ],
                'walkthrough' => [
                    [
                        'step' => 1,
                        'title' => 'Open the navigation settings',
                        'click_action' => 'Open the settings button at the bottom of the sidebar.',
                        'required_fields' => 'Personal or admin customization permission.',
                        'result' => 'The navigation preferences modal opens in the correct mode.',
                    ],
                    [
                        'step' => 2,
                        'title' => 'Hide or restore items',
                        'click_action' => 'Toggle the visibility of each link you use most often.',
                        'required_fields' => 'Selection of the target sidebar item and your permission level.',
                        'result' => 'Your own navigation list updates without affecting team defaults.',
                    ],
                    [
                        'step' => 3,
                        'title' => 'Jump to a screen quickly',
                        'click_action' => 'Use Ctrl+K or Cmd+K to open the command palette and search.',
                        'required_fields' => 'Any valid screen name or section label from the navigation list.',
                        'result' => 'The relevant screen opens without manual sidebar browsing.',
                    ],
                ],
                'decisions' => [
                    'trigger' => 'The user chooses whether to change personal or system-wide navigation settings.',
                    'branches' => [
                        ['status' => 'Personal', 'badge_color' => 'emerald', 'condition' => 'The user has personal customisation permission.', 'outcome' => 'Only their sidebar view is changed.'],
                        ['status' => 'Global', 'badge_color' => 'amber', 'condition' => 'The user is an authorized system administrator.', 'outcome' => 'The default navigation set is updated across the organization.'],
                        ['status' => 'Reset', 'badge_color' => 'rose', 'condition' => 'The user wants to restore the default layout.', 'outcome' => 'The sidebar returns to the standard system arrangement.'],
                    ],
                ],
                'example' => [
                    'title' => 'A focused sales workspace',
                    'text' => 'A sales representative keeps CRM Leads, Sales Orders, and customer records visible, and hides production screens that are not part of their daily work.',
                ],
                'pitfalls' => [
                    'Personal changes affect only your own navigation.',
                    'System-wide navigation settings are reserved for authorized administrators.',
                ],
                'steps' => [
                    ['step' => 1, 'title' => 'Open the navigation settings', 'desc' => 'Choose the settings button at the bottom of the sidebar to open your navigation preferences.'],
                    ['step' => 2, 'title' => 'Hide or restore items', 'desc' => 'Use the visibility controls to hide screens you do not use. Choose Restore System Defaults to bring the standard items back.'],
                    ['step' => 3, 'title' => 'Jump to a screen quickly', 'desc' => 'Press Ctrl+K on Windows or Linux, or Cmd+K on Mac, then search for a screen by name.'],
                ],
                'action_route' => 'dashboard',
                'action_label' => 'Back to Dashboard',
            ],
        ];
    }
}
