<?php

namespace App\Http\Controllers;

use App\Enums\CompanyCategory;
use App\Http\Services\AnnualPlanService;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The Annual Occupational Health Plan of the current company as a PDF.
 */
class AnnualPlanController extends Controller
{
    /**
     * Handle the incoming request. Not found when the regulation gives the
     * company no category: there is no format for it.
     */
    public function __invoke(Request $request, AnnualPlanService $service): StreamedResponse
    {
        $company = CurrentCompany::get($request);
        $category = CompanyCategory::fromCompany($company);

        abort_if($category === null, 404);

        $plan = $service->build($company, $category);

        return download_pdf('documents.annual-plan', $plan, "plan-anual-{$plan['year']}-{$company->slug}.pdf");
    }
}
