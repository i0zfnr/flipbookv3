<?php

namespace App\Services;

use FPDF;

class BookPdfGeneratorService
{
    /**
     * Generate an authentic, beautifully formatted course module PDF for DBM30263.
     */
    public function generateStatisticsBook(string $outputPath): void
    {
        $pdf = new class('P', 'mm', 'A4') extends FPDF
        {
            public int $currentPageNum = 1;

            public bool $isCover = false;

            public function Header(): void
            {
                if ($this->isCover) {
                    return;
                }
                $this->SetFont('Arial', 'I', 8);
                $this->SetTextColor(120, 120, 120);
                $this->Cell(0, 8, 'DBM30263: INTRODUCTION TO STATISTICS - POLITEKNIK MALAYSIA', 'B', 1, 'L');
                $this->Ln(4);
            }

            public function Footer(): void
            {
                if ($this->isCover) {
                    return;
                }
                $this->SetY(-15);
                $this->SetFont('Arial', '', 8);
                $this->SetTextColor(140, 140, 140);
                $this->Cell(100, 10, 'Department of Mathematics, Science & Computer', 'T', 0, 'L');
                $this->Cell(0, 10, 'Page '.$this->PageNo(), 'T', 1, 'R');
            }
        };

        $pdf->SetAutoPageBreak(false);
        $pdf->SetMargins(20, 15, 20);

        // PAGE 1: OFFICIAL COVER
        $pdf->isCover = true;
        $pdf->AddPage();

        // Top decorative bar
        $pdf->SetFillColor(29, 78, 216); // Royal Blue #1D4ED8
        $pdf->Rect(0, 0, 210, 12, 'F');

        $pdf->Ln(20);
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->SetTextColor(70, 70, 70);
        $pdf->Cell(0, 6, 'KEMENTERIAN PENDIDIKAN TINGGI MALAYSIA', 0, 1, 'C');
        $pdf->Cell(0, 6, 'JABATAN PENDIDIKAN POLITEKNIK DAN KOLEJ KOMUNITI', 0, 1, 'C');

        $pdf->Ln(25);
        $pdf->SetFont('Arial', 'B', 14);
        $pdf->SetTextColor(29, 78, 216);
        $pdf->Cell(0, 8, 'COURSE CODE: DBM30263', 0, 1, 'C');

        $pdf->Ln(4);
        $pdf->SetFont('Arial', 'B', 24);
        $pdf->SetTextColor(23, 23, 23);
        $pdf->MultiCell(0, 11, "INTRODUCTION TO\nSTATISTICS", 0, 'C');

        $pdf->Ln(8);
        $pdf->SetFont('Arial', '', 11);
        $pdf->SetTextColor(100, 100, 100);
        $pdf->Cell(0, 6, 'COMPREHENSIVE MODULAR LEARNING GUIDE', 0, 1, 'C');
        $pdf->Cell(0, 6, 'For Engineering & Technical Diploma Programmes', 0, 1, 'C');

        // Center emblem / box
        $pdf->Ln(20);
        $pdf->SetDrawColor(220, 225, 230);
        $pdf->SetFillColor(248, 250, 252);
        $pdf->Rect(45, 130, 120, 70, 'DF');

        $pdf->SetXY(45, 140);
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->SetTextColor(30, 41, 59);
        $pdf->Cell(120, 6, 'CORE SYLLABUS TOPICS', 0, 1, 'C');

        $pdf->SetFont('Arial', '', 9.5);
        $pdf->SetTextColor(71, 85, 105);
        $pdf->SetX(50);
        $pdf->Cell(110, 6, '1. Introduction to Data & Variables', 0, 1, 'L');
        $pdf->SetX(50);
        $pdf->Cell(110, 6, '2. Grouped Frequency Distributions & Ogives', 0, 1, 'L');
        $pdf->SetX(50);
        $pdf->Cell(110, 6, '3. Measures of Central Tendency (Mean, Median, Mode)', 0, 1, 'L');
        $pdf->SetX(50);
        $pdf->Cell(110, 6, '4. Measures of Dispersion (Variance & Std Dev)', 0, 1, 'L');
        $pdf->SetX(50);
        $pdf->Cell(110, 6, '5. Correlation Analysis & Linear Regression', 0, 1, 'L');

        // Bottom Cover details
        $pdf->SetXY(20, 240);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetTextColor(30, 41, 59);
        $pdf->Cell(0, 5, 'DEPARTMENT OF MATHEMATICS, SCIENCE AND COMPUTER', 0, 1, 'C');
        $pdf->SetFont('Arial', '', 9);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->Cell(0, 5, 'Politeknik Sultan Salahuddin Abdul Aziz Shah', 0, 1, 'C');
        $pdf->Cell(0, 5, 'Official Academic Repository • Edition 2026', 0, 1, 'C');

        $pdf->isCover = false;

        // Helper function for body pages
        $addContentPage = function (string $chapter, string $title, array $sections) use ($pdf): void {
            $pdf->AddPage();

            // Chapter Tag
            $pdf->SetFont('Arial', 'B', 9);
            $pdf->SetTextColor(29, 78, 216);
            $pdf->Cell(0, 5, strtoupper($chapter), 0, 1, 'L');

            // Page Title
            $pdf->SetFont('Arial', 'B', 16);
            $pdf->SetTextColor(17, 24, 39);
            $pdf->Cell(0, 8, $title, 0, 1, 'L');
            $pdf->Ln(2);

            foreach ($sections as $sec) {
                if (! empty($sec['heading'])) {
                    $pdf->SetFont('Arial', 'B', 11);
                    $pdf->SetTextColor(30, 41, 59);
                    $pdf->Cell(0, 6, $sec['heading'], 0, 1, 'L');
                    $pdf->Ln(1);
                }

                if (! empty($sec['body'])) {
                    $pdf->SetFont('Arial', '', 9.5);
                    $pdf->SetTextColor(51, 65, 85);
                    $pdf->MultiCell(0, 5, $sec['body'], 0, 'L');
                    $pdf->Ln(3);
                }

                if (! empty($sec['box'])) {
                    $pdf->SetDrawColor(203, 213, 225);
                    $pdf->SetFillColor(241, 245, 249);
                    $x = $pdf->GetX();
                    $y = $pdf->GetY();
                    $pdf->Rect($x, $y, 170, $sec['box_h'] ?? 20, 'DF');
                    $pdf->SetXY($x + 4, $y + 3);
                    $pdf->SetFont('Courier', 'B', 9.5);
                    $pdf->SetTextColor(15, 23, 42);
                    $pdf->MultiCell(162, 5, $sec['box'], 0, 'L');
                    $pdf->SetXY($x, $y + ($sec['box_h'] ?? 20) + 3);
                }

                if (! empty($sec['table'])) {
                    $pdf->SetFont('Arial', 'B', 8.5);
                    $pdf->SetFillColor(226, 232, 240);
                    $pdf->SetTextColor(15, 23, 42);

                    // Table Header
                    foreach ($sec['table']['headers'] as $w => $h) {
                        $pdf->Cell($w, 6, $h, 1, 0, 'C', true);
                    }
                    $pdf->Ln();

                    // Table Rows
                    $pdf->SetFont('Arial', '', 8.5);
                    $pdf->SetTextColor(51, 65, 85);
                    foreach ($sec['table']['rows'] as $row) {
                        $idx = 0;
                        foreach ($sec['table']['headers'] as $w => $h) {
                            $pdf->Cell($w, 5.5, $row[$idx] ?? '', 1, 0, 'C');
                            $idx++;
                        }
                        $pdf->Ln();
                    }
                    $pdf->Ln(3);
                }
            }
        };

        // PAGE 2: TABLE OF CONTENTS & LEARNING OUTCOMES
        $addContentPage('General Syllabus', 'Course Overview & Assessment Breakdown', [
            [
                'heading' => '1. Course Learning Outcomes (CLO)',
                'body' => "Upon completion of this course, students will be able to:\n1. Apply statistical methods to analyze technical engineering datasets.\n2. Calculate accurately summary measures for grouped frequency distributions.\n3. Interpret bivariate relationships using Pearson product-moment linear correlation.",
            ],
            [
                'heading' => '2. Course Assessment Scheme',
                'body' => "The assessment scheme consists of Continuous Assessments (CA - 60%) and Final Examination (FE - 40%):\n- Theoretical Quizzes & Mind Checks: 15%\n- Laboratory Practical Works: 20%\n- Mid-Term Assessment: 25%\n- Final Examination: 40%",
            ],
            [
                'heading' => '3. Curriculum Outline',
                'body' => "Module 1: Fundamental Concepts & Data Classification\nModule 2: Tabular & Graphical Presentation of Data\nModule 3: Numerical Descriptions - Measures of Central Tendency\nModule 4: Numerical Descriptions - Measures of Dispersion\nModule 5: Bivariate Analysis - Correlation & Simple Linear Regression",
            ],
        ]);

        // PAGE 3: CHAPTER 1 - INTRODUCTION TO STATISTICS
        $addContentPage('Chapter 1', 'Fundamental Concepts & Variables', [
            [
                'heading' => '1.1 Definition of Statistics',
                'body' => "Statistics is the scientific discipline concerned with collecting, organizing, summarizing, presenting, analyzing, and drawing valid conclusions from data.\n\nIt is divided into two primary branches:\n- Descriptive Statistics: Methods of organizing, summarizing, and presenting data in an informative way (e.g., charts, means, percentages).\n- Inferential Statistics: Methods used to estimate a property of a population based on sample data.",
            ],
            [
                'heading' => '1.2 Population versus Sample',
                'body' => "A Population consists of all items or individuals about which you want to reach conclusions.\nA Sample is the portion of a population selected for analysis to represent the larger group.",
            ],
            [
                'heading' => '1.3 Types of Variables',
                'body' => "Variables are categorized into two main families:\n- Qualitative (Categorical): Yields non-numeric categories (e.g., gender, college department, automotive brand).\n- Quantitative (Numerical): Values that result from counting or measuring.\n  * Discrete: Distinct, countable values with no intermediate fractions (e.g., number of students, machine defects).\n  * Continuous: Can take any real value within a given continuum (e.g., tensile strength in MPa, temperature in Celsius, mass in grams).",
            ],
        ]);

        // PAGE 4: SCALES OF MEASUREMENT
        $addContentPage('Chapter 1 (Cont.)', 'Scales of Measurement & Data Collection', [
            [
                'heading' => '1.4 The Four Levels of Measurement',
                'body' => "Data can be classified into four hierarchical measurement scales:\n\n1. Nominal Scale: Data categorized with no natural mathematical ordering or ranking (e.g., eye color, religion, zip code).\n2. Ordinal Scale: Data categorized with a clear logical order or ranking, but intervals between ratings are not uniform (e.g., customer satisfaction rating: 1=Poor, 2=Fair, 3=Good, 4=Excellent).\n3. Interval Scale: Ordered data with equal differences between points, but no true absolute zero (e.g., temperature in Fahrenheit or Celsius). 0 deg C does not mean total absence of heat.\n4. Ratio Scale: Ordered numerical data with equal intervals AND a true absolute zero point (e.g., weight, height, time, voltage, salary). Zero indicates absolute absence of the quantity.",
            ],
            [
                'heading' => '1.5 Sampling Techniques',
                'body' => "Common sampling methods include:\n- Simple Random Sampling: Every element in the population has an equal chance of selection.\n- Systematic Sampling: Selecting every k-th item after an initial random start.\n- Stratified Sampling: Dividing population into homogeneous strata and sampling from each.\n- Cluster Sampling: Dividing population into geographic clusters and selecting entire clusters.",
            ],
        ]);

        // PAGE 5: CHAPTER 2 - DATA PRESENTATION & FREQUENCY DISTRIBUTION
        $addContentPage('Chapter 2', 'Frequency Distribution for Grouped Data', [
            [
                'heading' => '2.1 Constructing a Frequency Table',
                'body' => "When raw data sets contain 30 or more observations, organizing the numbers into grouped frequency distributions simplifies comprehension.\n\nEssential Components:\n- Class Limits: Smallest and largest values in each class interval (LCL and UCL).\n- Class Boundaries: Eliminate gaps between consecutive classes. For integer data, subtract 0.5 from LCL and add 0.5 to UCL.\n- Class Midpoint (x): x = (LCL + UCL) / 2\n- Class Width (c): Difference between two consecutive lower class boundaries.",
            ],
            [
                'heading' => '2.2 Worked Example: Distribution of Test Marks (n = 40)',
                'body' => 'Below is a grouped frequency table for 40 engineering students:',
                'table' => [
                    'headers' => [35 => 'Class Limits', 35 => 'Class Boundaries', 30 => 'Midpoint (x)', 30 => 'Frequency (f)', 40 => 'Cum. Freq (F)'],
                    'rows' => [
                        ['20 - 29', '19.5 - 29.5', '24.5', '4', '4'],
                        ['30 - 39', '29.5 - 39.5', '34.5', '7', '11'],
                        ['40 - 49', '39.5 - 49.5', '44.5', '12', '23'],
                        ['50 - 59', '49.5 - 59.5', '54.5', '10', '33'],
                        ['60 - 69', '59.5 - 69.5', '64.5', '5', '38'],
                        ['70 - 79', '69.5 - 79.5', '74.5', '2', '40'],
                    ],
                ],
            ],
        ]);

        // PAGE 6: GRAPHICAL PRESENTATIONS
        $addContentPage('Chapter 2 (Cont.)', 'Histograms, Polygons & The Ogive', [
            [
                'heading' => '2.3 Graphical Tools for Grouped Data',
                'body' => "1. Histogram: A graph consisting of adjoining rectangular bars where the horizontal axis represents class boundaries and the vertical axis represents class frequency.\n\n2. Frequency Polygon: A line graph formed by connecting the midpoints of class intervals at heights proportional to frequency, tied to the x-axis at both ends.\n\n3. Cumulative Frequency Curve (Ogive): An S-shaped curve plotted by connecting upper class boundaries against cumulative frequencies. Used to estimate medians, quartiles, and percentiles without formulas.",
            ],
            [
                'heading' => 'Key Graphical Property',
                'box' => "In a histogram, rectangular bars MUST touch each other for continuous\nintervals. The mode can be estimated graphically from the highest bar.",
                'box_h' => 14,
            ],
        ]);

        // PAGE 7: CHAPTER 3 - MEASURES OF CENTRAL TENDENCY: MEAN
        $addContentPage('Chapter 3', 'Measures of Central Tendency - The Mean', [
            [
                'heading' => '3.1 Arithmetic Mean for Grouped Data',
                'body' => 'The arithmetic mean represents the mathematical average of a data set.',
                'box' => "Mean (x) = [ Sum of (f * x) ] / [ Sum of f ] = (Sum f*x) / n\n\nWhere:\n f = frequency of each class interval\n x = class midpoint\n n = Sum of f = total number of observations",
                'box_h' => 22,
            ],
            [
                'heading' => '3.2 Calculation Table',
                'body' => 'Calculating the mean using the marks data:',
                'table' => [
                    'headers' => [40 => 'Class Interval', 35 => 'Midpoint (x)', 35 => 'Frequency (f)', 60 => 'f * x'],
                    'rows' => [
                        ['20 - 29', '24.5', '4', '98.0'],
                        ['30 - 39', '34.5', '7', '241.5'],
                        ['40 - 49', '44.5', '12', '534.0'],
                        ['50 - 59', '54.5', '10', '545.0'],
                        ['60 - 69', '64.5', '5', '322.5'],
                        ['70 - 79', '74.5', '2', '149.0'],
                        ['Total', '-', 'n = 40', 'Sum(fx) = 1,890.0'],
                    ],
                ],
            ],
            [
                'heading' => '3.3 Result & Interpretation',
                'body' => "Mean (x) = 1890.0 / 40 = 47.25 marks.\n\nCharacteristics:\n- Utilizes every value in the distribution.\n- Uniquely determined for any numerical dataset.\n- Disadvantage: Greatly sensitive to extreme outliers.",
            ],
        ]);

        // PAGE 8: CHAPTER 3 - MEDIAN & MODE
        $addContentPage('Chapter 3 (Cont.)', 'Measures of Central Tendency - Median & Mode', [
            [
                'heading' => '3.4 Median for Grouped Data',
                'body' => 'The median is the exact center value dividing an arranged data set into two equal halves.',
                'box' => "Median = L_m + [ ( (n / 2) - F_(m-1) ) / f_m ] * c\n\nWhere:\n L_m = Lower boundary of median class\n n = Total frequency\n F_(m-1) = Cumulative frequency before median class\n f_m = Frequency of median class\n c = Class width",
                'box_h' => 26,
            ],
            [
                'heading' => '3.5 Mode for Grouped Data',
                'body' => 'The mode represents the most frequently observed value in the data set.',
                'box' => "Mode = L_mo + [ d1 / (d1 + d2) ] * c\n\nWhere:\n L_mo = Lower boundary of modal class (highest frequency)\n d1 = f_mo - f_(mo-1) (difference with preceding frequency)\n d2 = f_mo - f_(mo+1) (difference with succeeding frequency)\n c = Class width",
                'box_h' => 24,
            ],
        ]);

        // PAGE 9: SHAPES OF FREQUENCY DISTRIBUTIONS
        $addContentPage('Chapter 3 (Cont.)', 'Distribution Shapes & Empirical Relationships', [
            [
                'heading' => '3.6 Symmetrical vs Skewed Distributions',
                'body' => "The relative positioning of Mean, Median, and Mode reveals the overall skewness of a distribution:\n\n1. Symmetrical (Normal) Distribution:\n   Mean = Median = Mode\n   The bell curve is perfectly balanced around the central axis.\n\n2. Positively Skewed (Right-Skewed) Distribution:\n   Mode < Median < Mean\n   The tail extends to the right towards unusually large values, pulling the mean upwards.\n\n3. Negatively Skewed (Left-Skewed) Distribution:\n   Mean < Median < Mode\n   The tail extends to the left towards unusually small values, pulling the mean downwards.",
            ],
            [
                'heading' => 'Empirical Pearson Approximation',
                'box' => "For moderately skewed distributions:\n  Mode = 3(Median) - 2(Mean)\n  Skewness Coefficient = [ Mean - Mode ] / Standard Deviation",
                'box_h' => 16,
            ],
        ]);

        // PAGE 10: CHAPTER 4 - MEASURES OF DISPERSION
        $addContentPage('Chapter 4', 'Measures of Dispersion - Variance & Std Dev', [
            [
                'heading' => '4.1 Purpose of Dispersion Measures',
                'body' => 'Two data sets may share identical arithmetic means yet possess vastly different spreads. Measures of dispersion quantify the extent to which data points scatter around the center.',
            ],
            [
                'heading' => '4.2 Sample Variance (s^2) and Standard Deviation (s)',
                'box' => "Sample Variance:\n s^2 = [ Sum(f * x^2) - ( (Sum(f * x))^2 / n ) ] / (n - 1)\n\nSample Standard Deviation:\n s = Sqrt( s^2 )",
                'box_h' => 20,
            ],
            [
                'heading' => '4.3 Key Mathematical Properties',
                'body' => "- Standard deviation is never negative (s >= 0).\n- s = 0 if and only if all values in the data set are identical.\n- Standard deviation expresses dispersion in the original units of measurement (unlike variance, which is squared).\n- Standard deviation is widely used for quality control, tolerance limits, and risk analysis in engineering.",
            ],
        ]);

        // PAGE 11: QUARTILES & OUTLIER DETECTION
        $addContentPage('Chapter 4 (Cont.)', 'Quartiles & Outlier Detection', [
            [
                'heading' => '4.4 Quartiles and Interquartile Range (IQR)',
                'body' => "Quartiles partition an ordered data set into four equal quarters:\n- First Quartile (Q1): 25th percentile\n- Second Quartile (Q2): 50th percentile (Median)\n- Third Quartile (Q3): 75th percentile\n\nInterquartile Range (IQR) = Q3 - Q1\nSemi-Interquartile Range = (Q3 - Q1) / 2",
            ],
            [
                'heading' => '4.5 Detecting Outliers using Fences',
                'box' => "Lower Inner Fence = Q1 - 1.5 * (IQR)\nUpper Inner Fence = Q3 + 1.5 * (IQR)\n\nAny observation falling strictly beyond these fences is classified\nas a statistical outlier.",
                'box_h' => 18,
            ],
        ]);

        // PAGE 12: CHAPTER 5 - CORRELATION ANALYSIS
        $addContentPage('Chapter 5', 'Correlation Analysis & Pearson Coefficient', [
            [
                'heading' => '5.1 Bivariate Data and Scatter Plots',
                'body' => 'Bivariate data involves two variables measured on the same individual (e.g., machine speed vs bearing temperature). A scatter plot visually displays the relationship between the independent variable (x) and dependent variable (y).',
            ],
            [
                'heading' => '5.2 Pearson Product-Moment Correlation (r)',
                'box' => 'r = [ n*Sum(xy) - (Sum x)(Sum y) ] / Sqrt[ ( n*Sum(x^2) - (Sum x)^2 ) * ( n*Sum(y^2) - (Sum y)^2 ) ]',
                'box_h' => 15,
            ],
            [
                'heading' => '5.3 Interpretation Guidelines for r',
                'body' => "The coefficient r strictly ranges from -1.0 to +1.0:\n- r = +1.0: Perfect positive linear correlation.\n- +0.7 <= r < 1.0: Strong positive linear correlation.\n- -0.7 < r <= -1.0: Strong negative linear correlation.\n- r = 0.0: No linear relationship exists between variables.",
            ],
        ]);

        // PAGE 13: CHAPTER 5 - LINEAR REGRESSION
        $addContentPage('Chapter 5 (Cont.)', 'Simple Linear Regression Analysis', [
            [
                'heading' => '5.4 The Least Squares Regression Line',
                'body' => 'Regression analysis models the relationship between dependent variable y and independent variable x to make forecasts and predictions.',
                'box' => "Regression Equation: y_hat = a + b*x\n\nSlope (b):\n b = [ n*Sum(xy) - (Sum x)(Sum y) ] / [ n*Sum(x^2) - (Sum x)^2 ]\n\ny-Intercept (a):\n a = y_bar - b * (x_bar)",
                'box_h' => 22,
            ],
            [
                'heading' => '5.5 Coefficient of Determination (r^2)',
                'body' => 'r^2 indicates the proportion of total variation in y that is explained by the linear relationship with x. For example, r = 0.90 gives r^2 = 0.81, meaning 81% of the variation in y is explained by variable x.',
            ],
        ]);

        // PAGE 14: SUMMARY FORMULA SHEET & PRACTICE PROBLEMS
        $addContentPage('Review', 'Summary Formula Sheet & Practice Exam', [
            [
                'heading' => 'Master Formula Reference',
                'box' => "1. Grouped Mean: x_bar = Sum(f*x) / n\n2. Grouped Median: L_m + [ (n/2 - F_(m-1)) / f_m ] * c\n3. Grouped Mode: L_mo + [ d1 / (d1 + d2) ] * c\n4. Sample Variance: s^2 = [ Sum(f*x^2) - (Sum fx)^2 / n ] / (n - 1)\n5. Standard Deviation: s = Sqrt(s^2)\n6. Pearson r: [ n*Sum(xy) - (Sum x)(Sum y) ] / Sqrt[ (n*Sum(x^2) - (Sum x)^2)(n*Sum(y^2) - (Sum y)^2) ]\n7. Regression Slope b: [ n*Sum(xy) - (Sum x)(Sum y) ] / [ n*Sum(x^2) - (Sum x)^2 ]",
                'box_h' => 38,
            ],
            [
                'heading' => 'Self-Review Practice Problem',
                'body' => "A quality engineer recorded the diameter of 50 precision steel pins:\n(a) Form a grouped frequency distribution with class width c = 5.\n(b) Compute the sample mean, median, and sample standard deviation.\n(c) Determine whether the manufacturing process output is positively or negatively skewed.",
            ],
        ]);

        $pdf->Output('F', $outputPath);
    }
}
